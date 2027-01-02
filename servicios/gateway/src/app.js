//Crea una aplicación Express que actúa como un
// gateway para varios servicios, manejando autenticación, 
// límites de uso y enrutamiento de solicitudes.

// El gateway recibe solicitudes de los clientes y las reenvía 
// a los servicios correspondientes.

// Se asegura de que cada solicitud tenga un ID único,
// aplica límites de uso para evitar abusos, y verifica tokens JWT 
// para autenticación antes de permitir el acceso a los servicios.
import { randomUUID } from 'node:crypto';

// Lee la llave pública desde un archivo para verificar tokens JWT.
import { readFileSync } from 'node:fs';
import express from 'express';

//Cuenta solicitudes por minuto y responde con 429 si se excede el límite.
import { rateLimit } from 'express-rate-limit';
// Importa middleware para limitar la tasa de solicitudes 
// y para crear un proxy HTTP.
import { createProxyMiddleware } from 'http-proxy-middleware';
import jwt from 'jsonwebtoken';



export function crearApp({ servicios, rutaLlavePublica, limitePorMinuto = 60, limiteLogin = 10 }) {
  const app = express();
  app.disable('x-powered-by');


  app.get('/health', (req, res) => res.json({ estado: 'ok' }));

  // 1. ID de la solicitud. Siempre lo pone el Gateway, aunque el cliente mande otro.
  app.use((req, res, next) => {
    const inicio = Date.now();
    //Crea el ID de la solicitud y lo agrega a
    //  los encabezados de la solicitud y la respuesta.
    req.id = `req-${randomUUID()}`;
    req.headers['x-request-id'] = req.id;
    res.setHeader('X-Request-Id', req.id);

    res.on('finish', () => {
      console.log(JSON.stringify({
        servicio: 'gateway',
        solicitud_id: req.id,
        metodo: req.method,
        ruta: req.path,
        codigo: res.statusCode,
        ms: Date.now() - inicio,
      }));
    });
    next();
  });

  // 2. Límite de uso. Al superarlo responde 429 y Retry-After dice cuánto esperar.
  const limitar = (limit) => rateLimit({
    windowMs: 60_000,
    limit,
    standardHeaders: true,
    legacyHeaders: false,
    message: { message: 'Demasiadas solicitudes.' },
  });
  app.use(limitar(limitePorMinuto));

  // 3. Enrutamiento: pasa la solicitud completa al servicio que le toca.
  const enviarA = (destino) => createProxyMiddleware({
    target: destino,
    proxyTimeout: 30_000,
    on: {
      proxyRes: (respuesta) => delete respuesta.headers['x-request-id'],
      error: (error, req, res) => {
        console.error(JSON.stringify({ servicio: 'gateway', solicitud_id: req.id, error: error.code }));
        if (res.headersSent) return res.end();
        res.status(503).json({ message: 'El servicio no está disponible.' });
      },
    },
  });

  // El login es la única ruta sin token, porque ahí es donde se consigue.
  // Tiene un límite más bajo, para frenar a quien prueba muchas contraseñas.
  const aUsuarios = enviarA(servicios.usuarios);
  app.post('/api/v1/auth/login', limitar(limiteLogin), aUsuarios);

  // 4. Token. Todo lo que está debajo de esta línea lo exige.
  app.use((req, res, next) => {
    const [tipo, token] = (req.headers.authorization ?? '').split(' ');
    const llavePublica = readFileSync(rutaLlavePublica);

    try {
      if (tipo !== 'Bearer') throw new Error('sin token');
      // Solo acepta RS256: así nadie elige un método de firma más débil.
      jwt.verify(token, llavePublica, { algorithms: ['RS256'] });
    } catch {
      return res.status(401).json({ message: 'No autenticado.' });
    }
    next();
  });

  const aDeclaraciones = enviarA(servicios.declaraciones);
  const aTornaguias = enviarA(servicios.tornaguias);
  app.use((req, res, next) => {
    if (/^\/api\/v1\/(auth|usuarios)(\/|$)/.test(req.path)) return aUsuarios(req, res, next);
    if (/^\/api\/v1\/declaraciones(\/|$)/.test(req.path)) return aDeclaraciones(req, res, next);
    if (/^\/api\/v1\/tornaguias(\/|$)/.test(req.path)) return aTornaguias(req, res, next);
    res.status(404).json({ message: 'No encontrado.' });
  });

  // Errores inesperados: el detalle va al log, no al cliente.
  app.use((error, req, res, next) => {
    console.error(JSON.stringify({ servicio: 'gateway', solicitud_id: req.id, error: error.message }));
    res.status(500).json({ message: 'Error interno.' });
  });

  return app;
}

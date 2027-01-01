import express from 'express';

// Valores ficticios, en pesos por cada grado de alcohol.
const TARIFAS = { cajas: 555, botellas: 46, litros: 62 };
const MODOS = ['normal', 'lento', 'limite_429', 'error_500'];

export function crearApp({ apiKey, demoraMs = 10_000, esperaSegundos = 5 }) {
  const app = express();
  app.disable('x-powered-by');
  app.use(express.json());

  let modo = 'normal';

  app.use((req, res, next) => {
    res.on('finish', () => {
      if (req.path === '/health') return;
      console.log(JSON.stringify({
        servicio: 'simulador-tarifas',
        solicitud_id: req.headers['x-request-id'],
        ruta: req.path,
        modo,
        codigo: res.statusCode,
      }));
    });
    next();
  });

  app.get('/health', (req, res) => res.json({ estado: 'ok' }));

  // Cambia cómo se comporta la API, para provocar fallas a propósito.
  app.put('/admin/modo', (req, res) => {
    if (!MODOS.includes(req.body?.modo)) {
      return res.status(422).json({ message: `El modo debe ser: ${MODOS.join(', ')}.` });
    }
    modo = req.body.modo;
    res.json({ modo });
  });

  app.get('/v1/tarifas/:unidad', async (req, res) => {
    if (!apiKey || req.headers['x-api-key'] !== apiKey) {
      return res.status(401).json({ message: 'No autorizado.' });
    }

    if (modo === 'error_500') return res.status(500).json({ message: 'Error interno.' });
    if (modo === 'limite_429') {
      return res.status(429).set('Retry-After', String(esperaSegundos)).json({ message: 'Demasiadas solicitudes.' });
    }
    if (modo === 'lento') await new Promise((listo) => setTimeout(listo, demoraMs));

    const { unidad } = req.params;
    if (!Object.hasOwn(TARIFAS, unidad)) return res.status(404).json({ message: 'No encontrado.' });

    res.json({ unidad, valor_por_grado: TARIFAS[unidad], moneda: 'COP', vigente_desde: '2026-01-01' });
  });

  return app;
}

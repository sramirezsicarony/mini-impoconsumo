import { crearApp } from './app.js';

const app = crearApp({
  servicios: {
    usuarios: process.env.URL_USUARIOS,
    declaraciones: process.env.URL_DECLARACIONES,
    tornaguias: process.env.URL_TORNAGUIAS,
  },
  rutaLlavePublica: process.env.JWT_LLAVE_PUBLICA,
  limitePorMinuto: Number(process.env.LIMITE_POR_MINUTO ?? 60),
  limiteLogin: Number(process.env.LIMITE_LOGIN ?? 10),
});

const servidor = app.listen(8000, () => console.log('Gateway escuchando en el puerto 8000'));

// Docker envía esta señal al detener el contenedor.
process.on('SIGTERM', () => servidor.close(() => process.exit(0)));

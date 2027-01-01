import { crearApp } from './app.js';

const app = crearApp({
  apiKey: process.env.API_KEY,
  demoraMs: Number(process.env.DEMORA_MS ?? 10_000),
});

const servidor = app.listen(8000, () => console.log('Simulador de tarifas escuchando en el puerto 8000'));

// Docker envía esta señal al detener el contenedor.
process.on('SIGTERM', () => servidor.close(() => process.exit(0)));

import assert from 'node:assert/strict';
import { after, before, test } from 'node:test';
import { crearApp } from '../src/app.js';

let servidor;
let url;
before(async () => {
  await new Promise((listo) => {
    servidor = crearApp({ apiKey: 'clave', demoraMs: 200, esperaSegundos: 5 }).listen(0, listo);
  });
  url = `http://localhost:${servidor.address().port}`;
});
after(() => servidor.close());

const tarifa = (unidad = 'cajas', clave = 'clave') =>
  fetch(`${url}/v1/tarifas/${unidad}`, { headers: { 'X-Api-Key': clave } });
const cambiarModo = (modo) => fetch(`${url}/admin/modo`, {
  method: 'PUT', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ modo }),
});

test('entrega la tarifa como dice el contrato', async () => {
  const respuesta = await tarifa();
  assert.equal(respuesta.status, 200);
  assert.deepEqual(await respuesta.json(), {
    unidad: 'cajas', valor_por_grado: 555, moneda: 'COP', vigente_desde: '2026-01-01',
  });
});

test('rechaza una clave incorrecta y una unidad que no existe', async () => {
  assert.equal((await tarifa('cajas', 'otra')).status, 401);
  assert.equal((await tarifa('barriles')).status, 404);
});

test('falla a propósito según el modo y vuelve a la normalidad', async () => {
  await cambiarModo('error_500');
  assert.equal((await tarifa()).status, 500);

  await cambiarModo('limite_429');
  const limitada = await tarifa();
  assert.equal(limitada.status, 429);
  assert.equal(limitada.headers.get('retry-after'), '5');

  await cambiarModo('lento');
  const inicio = Date.now();
  assert.equal((await tarifa()).status, 200);
  assert.ok(Date.now() - inicio >= 190);

  await cambiarModo('normal');
  assert.equal((await tarifa()).status, 200);
  assert.equal((await cambiarModo('explotar')).status, 422);
});

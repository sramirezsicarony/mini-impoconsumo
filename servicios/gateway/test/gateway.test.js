import assert from 'node:assert/strict';
import { generateKeyPairSync } from 'node:crypto';
import { mkdtempSync, writeFileSync } from 'node:fs';
import http from 'node:http';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import { after, before, test } from 'node:test';
import jwt from 'jsonwebtoken';
import { crearApp } from '../src/app.js';

const nuevasLlaves = () => generateKeyPairSync('rsa', {
  modulusLength: 2048,
  publicKeyEncoding: { type: 'spki', format: 'pem' },
  privateKeyEncoding: { type: 'pkcs8', format: 'pem' },
});
const llaves = nuevasLlaves();
const rutaLlavePublica = join(mkdtempSync(join(tmpdir(), 'gateway-')), 'publica.pem');
writeFileSync(rutaLlavePublica, llaves.publicKey);

const token = (opciones = {}, llave = llaves.privateKey) =>
  jwt.sign({ rol: 'contribuyente', contribuyente_id: 7 }, llave, { algorithm: 'RS256', subject: '1', expiresIn: 60, ...opciones });

const abiertos = [];
const encender = (manejador) => new Promise((listo) => {
  const servidor = http.createServer(manejador).listen(0, () => {
    abiertos.push(servidor);
    listo(`http://localhost:${servidor.address().port}`);
  });
});

// Servicio falso: responde con lo que le llegó.
const eco = (nombre) => (req, res) => {
  let cuerpo = '';
  req.on('data', (parte) => (cuerpo += parte));
  req.on('end', () => {
    res.setHeader('Content-Type', 'application/json');
    res.end(JSON.stringify({ nombre, url: req.url, id: req.headers['x-request-id'], autorizacion: req.headers.authorization, cuerpo }));
  });
};

let servicios;
let url;
before(async () => {
  servicios = { usuarios: await encender(eco('usuarios')), declaraciones: await encender(eco('declaraciones')), tornaguias: await encender(eco('tornaguias')) };
  url = await encender(crearApp({ servicios, rutaLlavePublica, limitePorMinuto: 1000, limiteLogin: 3 }));
});
after(() => abiertos.forEach((servidor) => servidor.close()));

const pedir = (ruta, tokenUsado) => fetch(url + ruta, { headers: tokenUsado ? { Authorization: `Bearer ${tokenUsado}` } : {} });

test('sin token responde 401', async () => {
  const respuesta = await pedir('/api/v1/declaraciones');
  assert.equal(respuesta.status, 401);
  assert.deepEqual(await respuesta.json(), { message: 'No autenticado.' });
});

test('rechaza un token vencido, uno firmado con otra llave y uno sin firma', async () => {
  const malos = [
    token({ expiresIn: -10 }),
    token({}, nuevasLlaves().privateKey),
    jwt.sign({ rol: 'funcionario' }, null, { algorithm: 'none' }),
  ];
  for (const malo of malos) assert.equal((await pedir('/api/v1/declaraciones', malo)).status, 401);
});

test('envía cada ruta a su servicio, con la dirección completa y el token', async () => {
  const valido = token();
  const declaraciones = await (await pedir('/api/v1/declaraciones?estado=BORRADOR', valido)).json();
  assert.equal(declaraciones.nombre, 'declaraciones');
  assert.equal(declaraciones.url, '/api/v1/declaraciones?estado=BORRADOR');
  assert.equal(declaraciones.autorizacion, `Bearer ${valido}`);

  assert.equal((await (await pedir('/api/v1/auth/yo', valido)).json()).nombre, 'usuarios');
  assert.equal((await (await pedir('/api/v1/tornaguias/TOR-1', valido)).json()).nombre, 'tornaguias');
  assert.equal((await pedir('/api/v1/otra', valido)).status, 404);
});

test('asigna el ID aunque el cliente mande uno propio', async () => {
  const respuesta = await fetch(`${url}/api/v1/auth/yo`, {
    headers: { Authorization: `Bearer ${token()}`, 'X-Request-Id': 'inventado' },
  });
  const id = respuesta.headers.get('x-request-id');
  assert.match(id, /^req-/);
  assert.equal((await respuesta.json()).id, id);
});

test('el login no pide token, conserva el cuerpo y se limita', async () => {
  const entrar = () => fetch(`${url}/api/v1/auth/login`, { method: 'POST', body: '{"correo":"ana@example.com"}' });

  const primera = await entrar();
  assert.equal(primera.status, 200);
  assert.equal((await primera.json()).cuerpo, '{"correo":"ana@example.com"}');

  await entrar();
  await entrar();
  const cuarta = await entrar();
  assert.equal(cuarta.status, 429);
  assert.ok(Number(cuarta.headers.get('retry-after')) > 0);
  assert.deepEqual(await cuarta.json(), { message: 'Demasiadas solicitudes.' });
});

test('si un servicio está apagado responde 503 y el otro sigue', async () => {
  const conUnoApagado = await encender(crearApp({
    servicios: { ...servicios, declaraciones: 'http://localhost:1' }, rutaLlavePublica,
  }));
  const cabeceras = { headers: { Authorization: `Bearer ${token()}` } };
  assert.equal((await fetch(`${conUnoApagado}/api/v1/declaraciones`, cabeceras)).status, 503);
  assert.equal((await fetch(`${conUnoApagado}/api/v1/auth/yo`, cabeceras)).status, 200);
});

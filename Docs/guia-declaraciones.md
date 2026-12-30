# Guía corta: el servicio de Declaraciones

Léela en 5 minutos. El caso es ficticio y simplificado, como pide Igniweb.

## 1. El negocio

Quien produce o distribuye productos como cerveza o licor debe **declararlos**: decir qué producto es, cuánto lleva y a dónde va. Con eso se calcula un **impuesto**. Para transportar la mercancía necesita además un permiso, la **tornaguía**.

| Palabra | Qué es |
| --- | --- |
| Contribuyente | La persona o empresa que declara |
| Declaración | El formulario con los datos del producto y del transporte |
| Impuesto | Lo que se paga por ese producto |
| Tarifa | El valor que se usa para calcular el impuesto |
| Tornaguía | El permiso para transportar la mercancía |
| Hacienda | La entidad que aprueba o rechaza el permiso |

## 2. Un ejemplo

Ana distribuye cerveza y quiere llevar 100 cajas de Armenia a Pereira.

1. **Crea** la declaración con sus datos. Queda como `BORRADOR`.
2. La **presenta**. El sistema calcula el impuesto y queda `PRESENTADA`.
3. Tornaguías le pide el permiso a Hacienda.
4. Hacienda responde y la declaración queda `APROBADA` o `RECHAZADA`.

Crear y presentar son pasos distintos, como escribir un correo y enviarlo.

## 3. Quién pone cada dato

| Lo escribe Ana | Lo pone el sistema |
| --- | --- |
| Nombre y correo | Número, como `DEC-2026-000015` |
| Producto, fabricante y grado de alcohol | Estado |
| Cantidad y unidad | Impuesto |
| Origen, destino y placa | Fechas |

Si Ana pudiera escribir el impuesto, pondría cero. Si pudiera escribir el estado, se aprobaría sola.

## 4. El impuesto

```
impuesto = grado de alcohol x cantidad x valor por grado
249.750  = 4,5              x 100      x 555
```

La fórmula y los valores son inventados para este proyecto. El valor por grado lo entrega la API de tarifas.

## 5. Qué se le puede pedir a la API

| Ana quiere | Petición | Respuesta si sale bien |
| --- | --- | --- |
| Crear | `POST /api/v1/declaraciones` | 201, creada |
| Ver las suyas | `GET /api/v1/declaraciones` | 200 |
| Ver una | `GET /api/v1/declaraciones/DEC-2026-000015` | 200 |
| Presentarla | `POST /api/v1/declaraciones/DEC-2026-000015/presentar` | 200 |

| Algo sale mal | Código |
| --- | --- |
| Faltan datos o son inválidos | 422 |
| Esa declaración no existe | 404 |
| Ya estaba presentada | 409 |
| No inició sesión | 401 |
| Es de otra persona | 403 |

**200** significa "salió bien". **201** significa "salió bien y además se creó algo nuevo".

El detalle completo está en `openapi/declaraciones.yaml`.

## 6. Qué construimos hoy

Crear, listar y consultar. Presentar y calcular el impuesto van el día 2, cuando exista la API de tarifas.

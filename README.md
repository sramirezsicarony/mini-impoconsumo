# Mini-Impoconsumo

Sistema ficticio y simplificado para recibir declaraciones de productos sujetos al impuesto al consumo, calcular el impuesto correspondiente y tramitar ante Hacienda el permiso para transportar la mercancía.

El proyecto está desarrollado bajo una arquitectura de microservicios, donde cada servicio tiene una responsabilidad específica, administra sus propios datos y puede ejecutarse de manera independiente.

**Autor:** Santiago Ramírez Sicarony

## Estado del proyecto

| Pieza | Tecnología | Estado |
| --- | --- | --- |
| Declaraciones | Laravel 13, PHP 8.5 | Crear, listar, consultar y presentar. Cada quien ve solo las suyas |
| Usuarios | Laravel 13, PHP 8.5 | Login con JWT, dos roles y creación de usuarios |
| Gateway | Node.js con Express | Valida el token, limita el uso, enruta y asigna un ID |
| API de tarifas simulada | Node.js con Express | Entrega la tarifa y puede fallar a propósito |
| Tornaguías y cola de eventos | Laravel y RabbitMQ | Pendiente |
| API de Hacienda simulada | Node.js | Pendiente |
| Contribuyentes | Por definir | Pendiente |
| Notificaciones | Por definir | Pendiente |
| Interfaz web | Next.js | Pendiente |

## Arquitectura

![Diagrama de arquitectura](Docs/arquitectura.png)

El diagrama representa la arquitectura completa del sistema, incluyendo los servicios implementados y los que se encuentran pendientes de desarrollo.

El archivo editable del diagrama es `Docs/mini-impoconsumo-arquitectura.drawio`.

### Principios de arquitectura

- **Separación de responsabilidades:** cada microservicio se encarga de una función específica del negocio.
- **Independencia de datos:** cada servicio tiene su propia base de datos y es el único que puede acceder a ella.
- **Independencia de ejecución:** aunque todos los servicios se encuentran en un mismo repositorio, cada uno se ejecuta en su propio contenedor y puede desarrollarse y desplegarse independientemente.
- **Comunicación REST:** se utiliza para operaciones que necesitan una respuesta inmediata del servicio receptor.
- **Comunicación mediante eventos:** se utiliza para notificar que ocurrió una acción sin exigir que el servicio receptor esté disponible en ese momento. Los eventos pueden permanecer en la cola hasta que sean procesados.
- **Gateway:** funciona como punto de entrada al sistema y se encarga de gestionar la autenticación. Cada servicio es responsable de comprobar los permisos de acceso a sus propios recursos.

### Persistencia de datos

Se utiliza PostgreSQL 17 mediante Docker.

Cada microservicio tiene dos contenedores: uno para su código y otro para su propia base de datos. Así, si la base de un servicio se cae, las de los demás siguen funcionando.

La base de datos solo está conectada a la red privada de su servicio, por lo que ningún otro contenedor puede llegar a ella. Sus datos se guardan en un volumen propio.

Por ahora existen las bases de Declaraciones (`postgres-declaraciones`) y Usuarios (`postgres-usuarios`). Las demás se agregan junto con cada servicio.

La configuración de los contenedores y las bases de datos se encuentra en `docker-compose.yml`.

## Tecnologías utilizadas

| Tecnología | Uso |
| --- | --- |
| Laravel 13 | Desarrollo de microservicios |
| PHP 8.5 | Lenguaje de programación del servicio de Declaraciones |
| PostgreSQL 17 | Persistencia de datos |
| Docker | Contenedorización de los servicios |
| Docker Compose | Orquestación del entorno local |
| Node.js | Desarrollo de servicios y APIs simuladas |
| RabbitMQ | Gestión de eventos y comunicación asíncrona |
| Next.js | Desarrollo de la interfaz web |
| OpenAPI | Documentación y definición de contratos de las APIs |

## Cómo levantar el proyecto

Necesitas tener instalado [Docker Desktop](https://www.docker.com/products/docker-desktop/) y Git.

Los siguientes comandos están escritos para PowerShell.

**1. Descargar el proyecto**

```powershell
git clone https://github.com/sramirezsicarony/mini-impoconsumo.git
cd mini-impoconsumo
```

**2. Crear los archivos de configuración**

```powershell
Copy-Item .env.example .env
Copy-Item servicios\declaraciones\.env.example servicios\declaraciones\.env
Copy-Item servicios\usuarios\.env.example servicios\usuarios\.env
```

Abre el archivo `.env` ubicado en la raíz del proyecto y completa todos los valores. Utiliza únicamente letras y números. `USUARIOS_CLAVE_PRUEBA` será la contraseña de los usuarios de prueba y debe tener 8 caracteres o más.

**3. Levantar los contenedores**

```powershell
docker compose up -d --build
```

Este comando construye las imágenes necesarias y levanta los servicios definidos en Docker Compose.

**4. Preparar los servicios (solo la primera vez)**

Genera las claves de Laravel, las llaves del JWT, las tablas y los usuarios de prueba:

```powershell
docker compose exec declaraciones php artisan key:generate
docker compose exec usuarios php artisan key:generate
docker compose exec usuarios php artisan llaves:generar
docker compose exec declaraciones php artisan migrate
docker compose exec usuarios php artisan migrate
docker compose exec usuarios php artisan db:seed
```

**5. Comprobar el funcionamiento**

```powershell
curl.exe http://localhost:8000/health
```

Debe responder `{"estado":"ok"}`. Para probar el recorrido completo, usa la colección de Postman.

### Usuarios de prueba

Todos usan la contraseña que definiste en `USUARIOS_CLAVE_PRUEBA`.

| Correo | Rol | Contribuyente |
| --- | --- | --- |
| ana@example.com | contribuyente | 7 |
| pedro@example.com | contribuyente | 8 |
| licores@example.com | contribuyente | 9 |
| funcionario@example.com | funcionario | Ninguno |

### Direcciones

| Pieza | Dirección |
| --- | --- |
| Gateway, entrada al sistema | http://localhost:8000 |
| Declaraciones, solo para desarrollo | http://localhost:8001 |
| Usuarios, solo para desarrollo | http://localhost:8002 |
| API de tarifas simulada | http://localhost:9001 |

## Servicio de Declaraciones

Es el primer microservicio implementado y permite gestionar las declaraciones de productos.

Actualmente cuenta con cuatro operaciones principales:

| Operación | Método HTTP | Endpoint |
| --- | --- | --- |
| Crear declaración | POST | `/api/v1/declaraciones` |
| Listar declaraciones | GET | `/api/v1/declaraciones` |
| Consultar una declaración | GET | `/api/v1/declaraciones/{numero}` |
| Presentar una declaración | POST | `/api/v1/declaraciones/{numero}/presentar` |

### Funcionamiento de una solicitud

Cuando se recibe una solicitud para crear una declaración, se sigue este flujo:

1. **Rutas (`routes/api.php`):** identifica la URL y dirige la solicitud al controlador correspondiente.
2. **Validación (`CrearDeclaracionRequest`):** comprueba que los datos recibidos cumplan las reglas establecidas. Si no son válidos, responde con un código HTTP 422.
3. **Controlador (`DeclaracionController`):** ejecuta la operación correspondiente. En la creación, registra la declaración inicialmente en estado borrador.
4. **Modelo (`Declaracion`):** representa la información almacenada en la base de datos y define los campos que pueden asignarse mediante el cliente.
5. **Recurso (`DeclaracionResource`):** estructura la información que se devuelve en formato JSON.
6. **Respuesta HTTP:** cuando la declaración se crea correctamente, devuelve el código 201.

La creación utiliza una transacción de base de datos porque necesita realizar dos guardados: primero para obtener el identificador y después para completar el número de declaración. De esta manera, ambas operaciones se realizan correctamente o ninguna queda aplicada.

### Códigos de respuesta HTTP

| Código | Significado |
| --- | --- |
| 200 | Solicitud procesada correctamente |
| 201 | Recurso creado correctamente |
| 401 | El usuario no está autenticado |
| 403 | El usuario no tiene permisos para realizar la operación |
| 404 | El recurso solicitado no existe |
| 409 | La operación no puede realizarse en el estado actual |
| 422 | Los datos enviados no cumplen las validaciones |
| 429 | Se superó el límite de uso |
| 503 | El servicio está apagado o no responde |

### Cálculo del impuesto

Impuesto = grado de alcohol × cantidad × valor por grado. El valor por grado lo entrega la API de tarifas.

Si la API no responde, la declaración queda en `PRESENTADA` con el impuesto vacío. El contenedor `declaraciones-tareas` lo intenta de nuevo cada minuto.

## Cómo hacer fallar la API de tarifas

Cambia el modo con este comando. Se mantiene hasta que lo cambies otra vez:

```powershell
Invoke-RestMethod -Method Put http://localhost:9001/admin/modo -ContentType "application/json" -Body '{"modo":"error_500"}'
```

| Modo | Qué hace |
| --- | --- |
| `normal` | Entrega la tarifa |
| `lento` | Tarda 10 segundos en responder |
| `limite_429` | Responde 429 y pide esperar 5 segundos |
| `error_500` | Responde un error interno |

## Cómo probarlo

### Pruebas automatizadas

Las pruebas utilizan una base de datos en memoria, por lo que no modifican los datos reales del servicio.

```powershell
docker compose exec declaraciones php artisan test
docker compose exec usuarios php artisan test
docker compose exec gateway npm test
docker compose exec simulador-tarifas npm test
```

### Pruebas manuales

Importa en Postman la colección `Docs/postman/mini-impoconsumo.postman_collection.json`.

Escribe tu clave de prueba en la variable `clave` y ejecuta las carpetas en orden: sesión, permisos, presentar y fallas de tarifas.

## Contratos OpenAPI

Los contratos de las APIs se encuentran en:

`Docs/openapi`

Actualmente se cuenta con contratos para los cinco microservicios y las dos APIs simuladas.

Estos contratos permiten documentar los endpoints, los parámetros de entrada, las respuestas esperadas y los códigos HTTP de cada operación.

## Decisiones técnicas

### Cinco microservicios

- **Por qué:** se decidió separar el sistema en cinco servicios para mantener responsabilidades de negocio diferenciadas y evitar concentrar toda la lógica en un único componente. Esto facilita la evolución independiente de las funcionalidades y el aislamiento de los datos.
- **Alternativa descartada:** implementar únicamente los tres servicios mínimos exigidos por la guía.
- **Costo que acepto:** aumenta la complejidad inicial del proyecto, especialmente en la configuración, comunicación, pruebas y mantenimiento de los servicios.

### Un contenedor de base de datos por servicio

- **Por qué:** cada microservicio debe ser el único con acceso a sus datos, y la caída de una base no debe afectar a los demás servicios. También permite detener o actualizar un servicio con su base sin tocar los otros.
- **Alternativa descartada:** un solo contenedor de PostgreSQL con una base y un usuario por servicio. Fue la primera versión del proyecto y se cambió porque, si ese contenedor fallaba, todos los servicios se quedaban sin datos.
- **Costo que acepto:** se usan más memoria y más contenedores, y hay más configuración que mantener.

### Un solo repositorio

- **Por qué:** facilita la administración del proyecto, permite mantener una visión completa de la arquitectura y simplifica el desarrollo y la documentación de los diferentes servicios. La separación se mantiene a nivel de código, contenedores, responsabilidades y bases de datos.
- **Alternativa descartada:** utilizar un repositorio independiente para cada microservicio.
- **Costo que acepto:** el repositorio puede crecer considerablemente y requiere mantener una organización clara para evitar confusiones entre los servicios.

### Comunicación mediante eventos entre Declaraciones y Tornaguías

- **Por qué:** permite desacoplar los servicios. Cuando ocurre un evento, el servicio emisor no necesita esperar a que el receptor esté disponible para continuar con su operación.
- **Alternativa descartada:** utilizar únicamente llamadas REST para esta comunicación.
- **Costo que acepto:** se necesita gestionar una cola de mensajes, controlar los eventos pendientes y considerar que el procesamiento puede ocurrir de manera posterior a la operación que los originó.

### Notificación por correo electrónico al recibir una declaración

- **Por qué:** se busca informar al usuario cuando su declaración haya sido recibida por el sistema, sin depender de que Hacienda haya terminado de procesarla.
- **Alternativa descartada:** enviar una notificación únicamente después de recibir una respuesta de Hacienda.
- **Costo que acepto:** se incorpora una responsabilidad adicional de notificaciones y se debe gestionar el envío y los posibles errores de entrega.

## Organización del proyecto

```text
mini-impoconsumo/
│
├── Docs/
│   ├── openapi/
│   ├── postman/
│   └── mini-impoconsumo-arquitectura.drawio
│
├── servicios/
│   ├── declaraciones/
│   ├── gateway/
│   └── usuarios/
│
├── simuladores/
│   └── tarifas/
│
├── .env.example
├── .gitignore
├── docker-compose.yml
└── README.md
```

Esta estructura corresponde a la organización general del proyecto. Los servicios y sus archivos internos se irán incorporando a medida que avance el desarrollo.

## Detener el proyecto

Para detener los contenedores sin eliminar los datos persistidos:

```powershell
docker compose down
```

Los volúmenes de Docker se conservan, por lo que los datos de PostgreSQL permanecen disponibles cuando se vuelvan a levantar los contenedores.

Para detener los contenedores y eliminar también los volúmenes:

```powershell
docker compose down -v
```

**Importante:** este último comando elimina los datos persistidos en los volúmenes del proyecto.

## Próximos pasos

- Implementar el servicio de Tornaguías y la comunicación mediante RabbitMQ.
- Desarrollar la API simulada de Hacienda.
- Implementar el servicio de Contribuyentes.
- Implementar el servicio de Notificaciones.
- Desarrollar la interfaz web con Next.js.
- Ampliar las pruebas automatizadas y de integración.
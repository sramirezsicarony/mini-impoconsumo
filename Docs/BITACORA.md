# Bitácora · Mini-Impoconsumo

## Jornada 1

- **Fecha:** 30/12/2026
- **Nombre:** Santiago Ramírez Sicarony

### Aprendizaje

**¿Qué aprendí?**

Durante esta jornada aprendí cómo estructurar una aplicación basada en microservicios, entendiendo que cada servicio debe tener una responsabilidad específica y administrar sus propios datos, incluso cuando todos hacen parte de un mismo repositorio.

También aprendí a trabajar con Docker y Docker Compose para levantar el entorno de desarrollo, configurar PostgreSQL y crear bases de datos independientes para cada servicio. Comprendí conceptos como imágenes, contenedores, volúmenes, persistencia de datos y comunicación entre contenedores mediante redes.

En cuanto al desarrollo, aprendí cómo funciona el flujo de una petición en Laravel, desde que llega a una ruta hasta que se ejecuta el controlador, se realizan las validaciones, se interactúa con el modelo y se construye la respuesta. Implementé las funcionalidades iniciales para crear, listar y consultar declaraciones, además de comprender el uso de códigos de respuesta HTTP y transacciones en la base de datos.

Por último, reforcé mis conocimientos sobre APIs REST, eventos y contratos OpenAPI, entendiendo mejor las diferencias entre una comunicación síncrona y una asíncrona.

**¿Qué no entendí?**

Al principio tuve dificultades para comprender cómo se distribuyen las responsabilidades entre los microservicios y cómo se comunican entre ellos. Especialmente, me costó diferenciar cuándo es conveniente utilizar una petición REST y cuándo utilizar eventos.

También tuve algunas dudas con la configuración de Docker y PostgreSQL, principalmente sobre la ubicación de los archivos de configuración, la comunicación entre contenedores y la administración de las bases de datos.

En Laravel, necesitaba comprender mejor el recorrido completo de una solicitud y la responsabilidad de cada componente, ya que inicialmente no tenía completamente claro cómo se relacionaban las rutas, los controladores, los modelos, las validaciones y los recursos.

**¿Cómo lo resolví?**

Resolví estas dudas mediante consultas a la IA, solicitando explicaciones más detalladas y ejemplos prácticos que me permitieran entender los conceptos antes de continuar con la implementación.

También revisé la guía del proyecto de Igniweb para contrastar las decisiones de arquitectura y fui solucionando los problemas de configuración a medida que aparecían, probando nuevamente los comandos y verificando el funcionamiento de los servicios.

En el desarrollo de Laravel, fui revisando el flujo de cada funcionalidad y ejecutando pruebas para comprobar que las declaraciones se crearan, consultaran y listaran correctamente. Esto me permitió identificar errores y comprender mejor cómo funciona cada componente.

### Uso de IA

**¿Qué le pedí?**

Utilicé la IA como apoyo durante diferentes etapas del desarrollo. Le solicité ayuda para establecer un plan de trabajo, revisar y estructurar la arquitectura de microservicios, definir los contratos OpenAPI, configurar el entorno con Docker y PostgreSQL y desarrollar las primeras funcionalidades del servicio de Declaraciones en Laravel.

También le pedí explicaciones sobre conceptos técnicos que necesitaba comprender, apoyo para solucionar errores y orientación para documentar el proyecto en el README.

**¿Para qué se lo pedí?**

El objetivo fue utilizar la IA como una herramienta de apoyo para avanzar en la construcción del proyecto, resolver problemas técnicos y, al mismo tiempo, comprender las tecnologías y decisiones de arquitectura que estaba implementando.

No quería limitarme a copiar código o ejecutar instrucciones, sino entender qué estaba haciendo, por qué se hacía de esa manera y cómo se relacionaban las diferentes partes de la aplicación

**¿Qué acepté?**

Acepté varias propuestas que consideré adecuadas para el proyecto, entre ellas la utilización de PostgreSQL en un único contenedor con una base de datos independiente para cada microservicio, la organización del código en un solo repositorio y la definición de los contratos OpenAPI.

También acepté la propuesta de utilizar eventos para la comunicación entre Declaraciones y Tornaguías, ya que permite desacoplar la comunicación y evitar que la disponibilidad de un servicio dependa directamente del otro.

Adicionalmente, utilicé el código propuesto para implementar las funcionalidades iniciales de creación, consulta y listado de declaraciones.

**¿Qué cambié y por qué?**

Decidí mantener una arquitectura de cinco microservicios, aunque inicialmente la IA propuso reducirla a tres. Consideré importante conservar la estructura de cinco servicios de que la guía exigiera tres servicios, ya que agregar Usuarios y Contribuyentes para separar responsabilidades.

También propuse incorporar el envío de una notificación por correo electrónico cuando se recibe una declaración, definiendo los principales datos que debería contener ese aviso.

Adicionalmente, completé una de las pruebas del servicio de Declaraciones y revisé las propuestas de la IA para asegurarme de que estuvieran alineadas con los requerimientos y las decisiones del proyecto.


**¿Qué error o mala sugerencia detecté?**

Durante el proceso identifiqué varias inconsistencias en las respuestas de la IA. En una ocasión indicó que únicamente el servicio de Notificaciones consumía eventos, aunque el diagrama de arquitectura mostraba una distribución diferente.

También propuso modificar la arquitectura de cinco a tres microservicios, sin tener en cuenta la decisión que ya se había establecido.

En otros momentos proporcionó demasiadas instrucciones técnicas de una sola vez, especialmente durante la configuración de las bases de datos con Docker, lo que dificultó comprender y ejecutar correctamente los pasos.

Además, llegó a recomendar material de estudio sobre sagas sin que primero estuvieran suficientemente claros los límites y las responsabilidades de los servicios.

Estas situaciones me permitieron entender que la IA debe utilizarse como una herramienta de apoyo y que sus respuestas deben revisarse, contrastarse con los requerimientos y validarse mediante pruebas antes de aceptarlas.

---

# Bitácora · Mini-Impoconsumo

## Jornada 2

- **Fecha:** 31/12/2026
- **Nombre:** Santiago Ramírez Sicarony

### Aprendizaje

**¿Qué aprendí?**


**¿Qué no entendí?**


**¿Cómo lo resolví?**



### Uso de IA

**¿Qué le pedí?**

    revisando el proyecto antes del video, viste que las cinco bases estaban en un solo contenedor y que esa no era tu decisión.

**¿Para qué se lo pedí?**

Por qué importaba: si ese contenedor se caía, todos los servicios se quedaban sin datos.
Qué hiciste: separaste el código y la base de Declaraciones en dos contenedores, con una red privada entre ellos.
Cómo lo comprobaste: pasaron las 8 pruebas, la base respondió desde su red privada y no respondió desde la red general.
Qué aceptas a cambio: más memoria y más configuración.
Uso de IA: Claude entendió mal tu decisión y construyó un solo contenedor. Tú lo detectaste y Claude hizo la corrección.

**¿Qué acepté?**



**¿Qué cambié y por qué?**




**¿Qué error o mala sugerencia detecté?**


---




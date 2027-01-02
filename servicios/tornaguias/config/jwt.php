<?php

return [
    // Solo la pública: este servicio comprueba tokens, pero no puede crearlos.
    'llave_publica' => env('JWT_LLAVE_PUBLICA', '/llaves/publica/jwt.pem'),
];

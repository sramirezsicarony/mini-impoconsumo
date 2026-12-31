<?php

return [
    // Con la privada se firma. Solo la tiene este servicio.
    'llave_privada' => env('JWT_LLAVE_PRIVADA', '/llaves/privada/jwt.pem'),

    // Con la pública solo se comprueba. La comparten el Gateway y los demás servicios.
    'llave_publica' => env('JWT_LLAVE_PUBLICA', '/llaves/publica/jwt.pem'),

    // Segundos que dura el token.
    'duracion' => (int) env('JWT_DURACION', 3600),
];

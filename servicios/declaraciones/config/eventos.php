<?php

return [
    'host' => env('RABBITMQ_HOST', 'rabbitmq'),
    'puerto' => (int) env('RABBITMQ_PUERTO', 5672),
    'usuario' => env('RABBITMQ_USUARIO', 'impoconsumo'),
    'clave' => env('RABBITMQ_CLAVE'),

    // Aquí se publican todos los eventos. RabbitMQ los reparte según su tipo.
    'intercambio' => 'impoconsumo.eventos',

    // El buzón de este servicio. Se crea en rabbitmq/definiciones.json.
    'cola' => 'declaraciones.eventos',

    // Intentos antes de mandar un evento a la cola de mensajes fallidos.
    'intentos' => 3,
];

<?php

return [
    'url' => env('TARIFAS_URL', 'http://simulador-tarifas:8000'),
    'api_key' => env('TARIFAS_API_KEY'),

    // Segundos máximos de espera: para conectarse y para recibir la respuesta completa.
    'espera_conexion' => (float) env('TARIFAS_ESPERA_CONEXION', 1),
    'espera_respuesta' => (float) env('TARIFAS_ESPERA_RESPUESTA', 3),
];

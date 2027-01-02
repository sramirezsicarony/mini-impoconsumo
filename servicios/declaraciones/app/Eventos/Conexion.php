<?php

namespace App\Eventos;

use PhpAmqpLib\Connection\AMQPStreamConnection;

class Conexion
{
    public function abrir(): AMQPStreamConnection
    {
        return new AMQPStreamConnection(
            config('eventos.host'),
            config('eventos.puerto'),
            config('eventos.usuario'),
            config('eventos.clave'),
            connection_timeout: 3,
            read_write_timeout: 10,
            keepalive: true,
        );
    }
}

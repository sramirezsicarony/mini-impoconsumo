<?php

namespace App\Eventos;

use Closure;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Sleep;
use PhpAmqpLib\Message\AMQPMessage;
use Throwable;

// Recoge los mensajes del buzón de este servicio, uno por uno.
class Consumidor
{
    public function __construct(private Conexion $conexion) {}

    /** @param Closure(array): void $procesar */
    public function escuchar(Closure $procesar): void
    {
        $canal = $this->conexion->abrir()->channel();

        // Un mensaje a la vez: no entrega otro hasta confirmar el anterior.
        $canal->basic_qos(0, 1, false);
        $canal->basic_consume(config('eventos.cola'), callback: fn (AMQPMessage $mensaje) => $this->atender($mensaje, $procesar));

        // Espera mensajes sin parar. Si se pierde la conexión, el programa termina y Docker lo reinicia.
        while ($canal->is_consuming()) {
            $canal->wait();
        }
    }

    public function atender(AMQPMessage $mensaje, Closure $procesar): void
    {
        $evento = json_decode($mensaje->getBody(), true);

        if (! is_array($evento) || ! isset($evento['id'], $evento['tipo'], $evento['datos'])) {
            Log::error('Mensaje que no se puede leer: va a la cola de fallidos');
            $mensaje->nack(requeue: false);

            return;
        }

        // Desde aquí, los logs llevan el mismo ID de la solicitud que inició el trámite.
        Context::add('solicitud_id', $evento['solicitud_id'] ?? null);
        $registro = ['evento_id' => $evento['id'], 'tipo' => $evento['tipo']];

        for ($intento = 1; $intento <= config('eventos.intentos'); $intento++) {
            $this->esperarBaseDeDatos();

            try {
                $procesar($evento);
                // Hasta esta confirmación, RabbitMQ conserva el mensaje.
                $mensaje->ack();
                Log::info('Evento procesado', $registro);

                return;
            } catch (Throwable $e) {
                Log::warning('Falló el evento', [...$registro, 'intento' => $intento, 'motivo' => $e->getMessage()]);

                if ($intento < config('eventos.intentos')) {
                    Sleep::for($intento)->seconds();
                }
            }
        }

        Log::error('Evento enviado a la cola de fallidos', $registro);
        $mensaje->nack(requeue: false);
    }

    // Una base apagada no es culpa del mensaje: se espera, sin gastar intentos.
    private function esperarBaseDeDatos(): void
    {
        while (true) {
            try {
                DB::select('select 1');

                return;
            } catch (Throwable) {
                Log::warning('La base de datos no responde. Se espera para continuar.');
                Sleep::for(2)->seconds();
            }
        }
    }
}

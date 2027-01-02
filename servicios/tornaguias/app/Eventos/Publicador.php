<?php

namespace App\Eventos;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use PhpAmqpLib\Channel\AMQPChannel;
use PhpAmqpLib\Message\AMQPMessage;

// Lleva a RabbitMQ los avisos que esperan en la tabla outbox.
class Publicador
{
    public function __construct(private Conexion $conexion) {}

    public function publicarPendientes(): int
    {
        // Sin pendientes, ni siquiera se conecta.
        if (! EventoSaliente::whereNull('publicado_en')->exists()) {
            return 0;
        }

        $conexion = $this->conexion->abrir();

        try {
            $canal = $conexion->channel();
            // RabbitMQ debe confirmar que guardó cada mensaje.
            $canal->confirm_select();

            $publicados = 0;
            while ($publicados < 100 && $this->publicarSiguiente($canal)) {
                $publicados++;
            }

            return $publicados;
        } finally {
            $conexion->close();
        }
    }

    private function publicarSiguiente(AMQPChannel $canal): bool
    {
        return DB::transaction(function () use ($canal) {
            // Bloquea el aviso para que nadie más lo publique al mismo tiempo.
            $evento = EventoSaliente::whereNull('publicado_en')->oldest()->orderBy('id')->lockForUpdate()->first();

            if (! $evento) {
                return false;
            }

            $mensaje = new AMQPMessage(json_encode([
                'id' => $evento->id,
                'tipo' => $evento->tipo,
                'solicitud_id' => $evento->solicitud_id,
                'ocurrido_en' => $evento->created_at->toIso8601String(),
                'datos' => $evento->datos,
            ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE), [
                'message_id' => $evento->id,
                'content_type' => 'application/json',
                // Se guarda en disco: sobrevive si RabbitMQ se reinicia.
                'delivery_mode' => AMQPMessage::DELIVERY_MODE_PERSISTENT,
            ]);

            $canal->basic_publish($mensaje, config('eventos.intercambio'), $evento->tipo);

            // Primero espera la confirmación y después lo marca. Si se cae en el medio,
            // el aviso sale dos veces, pero nunca se pierde. Quien lo recibe descarta el repetido.
            $canal->wait_for_pending_acks(5);

            $evento->update(['publicado_en' => now()]);

            Log::info('Evento publicado', ['evento_id' => $evento->id, 'tipo' => $evento->tipo, 'solicitud_id' => $evento->solicitud_id]);

            return true;
        });
    }
}

<?php

namespace App\Console\Commands;

use App\Eventos\Publicador;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

class PublicarEventos extends Command
{
    protected $signature = 'eventos:publicar';

    protected $description = 'Publica en RabbitMQ los avisos pendientes de la tabla outbox';

    public function handle(Publicador $publicador): int
    {
        try {
            $publicados = $publicador->publicarPendientes();
        } catch (Throwable $e) {
            // Los avisos siguen guardados: salen cuando RabbitMQ vuelva.
            Log::warning('No se pudo publicar. Se intentará de nuevo.', ['motivo' => $e->getMessage()]);

            return self::FAILURE;
        }

        if ($publicados > 0) {
            $this->info("Publicados: {$publicados}.");
        }

        return self::SUCCESS;
    }
}

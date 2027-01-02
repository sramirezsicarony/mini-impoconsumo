<?php

namespace App\Console\Commands;

use App\Enums\EstadoDeclaracion;
use App\Models\Declaracion;
use App\Servicios\PresentarDeclaracion;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Context;

class CalcularPendientes extends Command
{
    protected $signature = 'declaraciones:calcular-pendientes';

    protected $description = 'Calcula el impuesto de las declaraciones presentadas que quedaron sin él';

    public function handle(PresentarDeclaracion $servicio): int
    {
        $pendientes = Declaracion::where('estado', EstadoDeclaracion::Presentada)
            ->whereNull('impuesto')
            ->oldest('presentada_en')
            ->limit(100)
            ->get();

        $listas = 0;

        foreach ($pendientes as $declaracion) {
            // Recupera el ID de cuando se presentó, para seguir el mismo trámite en los logs.
            Context::add('solicitud_id', $declaracion->solicitud_id);

            // Si la tarifa sigue sin responder, se deja para el siguiente minuto.
            if (! $servicio->completarImpuesto($declaracion)) {
                break;
            }
            $listas++;
        }

        $this->info("Calculadas: {$listas} de {$pendientes->count()}.");

        return self::SUCCESS;
    }
}

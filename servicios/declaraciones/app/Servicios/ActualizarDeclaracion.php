<?php

namespace App\Servicios;

use App\Enums\EstadoDeclaracion;
use App\Models\Declaracion;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

// Cambia el estado de la declaración cuando Tornaguías avisa el resultado.
class ActualizarDeclaracion
{
    public function desdeEvento(array $evento): void
    {
        $estado = match ($evento['tipo']) {
            'TornaguiaAprobada' => EstadoDeclaracion::Aprobada,
            'TornaguiaRechazada' => EstadoDeclaracion::Rechazada,
        };

        DB::transaction(function () use ($evento, $estado) {
            $declaracion = Declaracion::where('numero', $evento['datos']['numero_declaracion'])->lockForUpdate()->firstOrFail();

            // APROBADA y RECHAZADA son finales: un aviso repetido o atrasado no cambia nada.
            if ($declaracion->estado !== EstadoDeclaracion::Presentada) {
                Log::info('Aviso ignorado: la declaración ya tenía resultado', ['numero' => $declaracion->numero]);

                return;
            }

            $declaracion->estado = $estado;
            $declaracion->save();
        });
    }
}

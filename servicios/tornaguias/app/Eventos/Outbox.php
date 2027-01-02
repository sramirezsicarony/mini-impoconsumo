<?php

namespace App\Eventos;

use App\Enums\EstadoTornaguia;
use App\Models\Tornaguia;

// Guarda los avisos en la misma base que la tornaguía. Otro proceso los publica después.
class Outbox
{
    public function resultado(Tornaguia $tornaguia): void
    {
        EventoSaliente::create([
            'tipo' => $tornaguia->estado === EstadoTornaguia::Aprobada ? 'TornaguiaAprobada' : 'TornaguiaRechazada',
            'solicitud_id' => $tornaguia->solicitud_id,
            'datos' => [
                'numero_tornaguia' => $tornaguia->numero,
                'numero_declaracion' => $tornaguia->numero_declaracion,
                'contribuyente_id' => $tornaguia->contribuyente_id,
                'nombre_declarante' => $tornaguia->nombre_declarante,
                'correo_declarante' => $tornaguia->correo_declarante,
                'radicado_hacienda' => $tornaguia->radicado_hacienda,
                'motivo' => $tornaguia->motivo,
                'respondida_en' => $tornaguia->respondida_en->toIso8601String(),
            ],
        ]);
    }
}

<?php

namespace App\Servicios;

use App\Enums\EstadoTornaguia;
use App\Eventos\Outbox;
use App\Models\Tornaguia;
use Illuminate\Support\Facades\DB;

// Anota el resultado y guarda el aviso, juntos.
class ResolverTornaguia
{
    public function __construct(private Outbox $outbox) {}

    // Devuelve false si la tornaguía ya tenía un resultado.
    public function resolver(string $numero, EstadoTornaguia $resultado, ?string $motivo = null): bool
    {
        return DB::transaction(function () use ($numero, $resultado, $motivo) {
            $tornaguia = Tornaguia::where('numero', $numero)->lockForUpdate()->firstOrFail();

            if ($tornaguia->estado->esFinal()) {
                return false;
            }

            $tornaguia->estado = $resultado;
            $tornaguia->motivo = $motivo;
            $tornaguia->respondida_en = now();
            $tornaguia->save();

            $this->outbox->resultado($tornaguia);

            return true;
        });
    }
}

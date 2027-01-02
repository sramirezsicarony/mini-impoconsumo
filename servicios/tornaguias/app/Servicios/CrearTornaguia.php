<?php

namespace App\Servicios;

use App\Enums\EstadoTornaguia;
use App\Models\Tornaguia;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

// Crea la tornaguía cuando llega el aviso DeclaracionPresentada.
class CrearTornaguia
{
    public function desdeEvento(array $evento): void
    {
        // PENDIENTE: lo escribe Santiago. Reconocer un aviso repetido y no crear otra tornaguía.
        // Reglas, en tests/Feature/CrearTornaguiaTest.php. Por ahora siempre intenta crearla.
        $this->crear($evento);
    }

    private function crear(array $evento): void
    {
        $tornaguia = new Tornaguia($evento['datos']);
        $tornaguia->estado = EstadoTornaguia::Pendiente;
        $tornaguia->solicitud_id = $evento['solicitud_id'] ?? null;
        $tornaguia->save();

        // El número usa el id, que no existe hasta el primer guardado.
        $tornaguia->numero = sprintf('TOR-%d-%06d', now(config('app.zona_local'))->year, $tornaguia->id);
        $tornaguia->save();

        Log::info('Tornaguía creada', ['numero' => $tornaguia->numero, 'declaracion' => $tornaguia->numero_declaracion]);
    }
}

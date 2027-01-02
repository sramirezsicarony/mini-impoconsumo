<?php

namespace App\Console\Commands;

use App\Enums\EstadoTornaguia;
use App\Models\Tornaguia;
use App\Servicios\ResolverTornaguia;
use Illuminate\Console\Command;

// Provisional: el día 4 la respuesta llega por el webhook de Hacienda.
class ResolverTornaguiaManual extends Command
{
    protected $signature = 'tornaguias:resolver {numero : Por ejemplo TOR-2027-000001}
                            {resultado : aprobar o rechazar}
                            {--motivo= : Razón de la respuesta}';

    protected $description = 'Aprueba o rechaza una tornaguía a mano, mientras no existe Hacienda';

    public function handle(ResolverTornaguia $servicio): int
    {
        $resultado = ['aprobar' => EstadoTornaguia::Aprobada, 'rechazar' => EstadoTornaguia::Rechazada][$this->argument('resultado')] ?? null;

        if (! $resultado) {
            $this->error('El resultado debe ser: aprobar o rechazar.');

            return self::FAILURE;
        }

        $numero = $this->argument('numero');

        if (! Tornaguia::where('numero', $numero)->exists()) {
            $this->error("No existe la tornaguía {$numero}.");

            return self::FAILURE;
        }

        if (! $servicio->resolver($numero, $resultado, $this->option('motivo'))) {
            $this->warn("{$numero} ya tenía un resultado. No se cambió nada.");

            return self::SUCCESS;
        }

        $this->info("{$numero}: {$resultado->value}.");

        return self::SUCCESS;
    }
}

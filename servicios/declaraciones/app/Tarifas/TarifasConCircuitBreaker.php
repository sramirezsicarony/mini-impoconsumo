<?php

namespace App\Tarifas;

use Illuminate\Support\Facades\Cache;

// Deja de llamar por un tiempo cuando el proveedor está caído.
class TarifasConCircuitBreaker implements ProveedorDeTarifas
{
    public function __construct(private ProveedorDeTarifas $siguiente) {}

    public function valorPorGrado(string $unidad): int
    {
        // Abierto: responde que no hay tarifa, sin llamar.
        if (Cache::has('tarifas.abierto')) {
            throw new TarifaNoDisponible('Circuito abierto.', sePuedeReintentar: false);
        }

        try {
            $valor = $this->siguiente->valorPorGrado($unidad);
        } catch (TarifaNoDisponible $e) {
            $this->anotarFalla();
            throw $e;
        }

        // Respondió bien: borra la cuenta de fallas.
        Cache::forget('tarifas.fallas');

        return $valor;
    }

    private function anotarFalla(): void
    {
        // Si no hay cuenta, empieza en cero.
        Cache::add('tarifas.fallas', 0);
        $fallas = Cache::increment('tarifas.fallas');

        // Tres fallas seguidas: abre el circuito por 30 segundos.
        if ($fallas >= 3) {
            Cache::put('tarifas.abierto', true, 30);
        }
    }
}

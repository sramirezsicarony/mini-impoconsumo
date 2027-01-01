<?php

namespace App\Tarifas;

// Deja de llamar por un tiempo cuando el proveedor está caído.
class TarifasConCircuitBreaker implements ProveedorDeTarifas
{
    public function __construct(private ProveedorDeTarifas $siguiente) {}

    public function valorPorGrado(string $unidad): int
    {
        // PENDIENTE: lo escribe Santiago. Reglas, en tests/Feature/CircuitBreakerTest.php.
        // Por ahora siempre llama.
        return $this->siguiente->valorPorGrado($unidad);
    }
}

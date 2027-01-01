<?php

namespace App\Tarifas;

// Insiste cuando la falla parece pasajera.
class TarifasConReintentos implements ProveedorDeTarifas
{
    public function __construct(private ProveedorDeTarifas $siguiente) {}

    public function valorPorGrado(string $unidad): int
    {
        // PENDIENTE: lo escribe Santiago. Reglas, en tests/Feature/ReintentosTest.php.
        // Por ahora hace un solo intento.
        return $this->siguiente->valorPorGrado($unidad);
    }
}

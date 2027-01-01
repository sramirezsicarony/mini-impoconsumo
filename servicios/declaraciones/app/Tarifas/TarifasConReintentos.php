<?php

namespace App\Tarifas;

use Illuminate\Support\Sleep;

// Insiste cuando la falla parece pasajera.
class TarifasConReintentos implements ProveedorDeTarifas
{
    public function __construct(private ProveedorDeTarifas $siguiente) {}

    public function valorPorGrado(string $unidad): int
    {
        for ($intento = 1; $intento <= 3; $intento++) {
            try {
                // Si responde, entrega el valor y termina aquí.
                return $this->siguiente->valorPorGrado($unidad);
            } catch (TarifaNoDisponible $e) {
                // Se rinde si era el último intento, o si insistir no sirve.
                if ($intento === 3 || ! $this->puedeReintentar($e)) {
                    throw $e;
                }

                // Espera cada vez más, o lo que pidió el proveedor si es mayor.
                Sleep::for(max($intento * 100, $e->esperar * 1000))->milliseconds();
            }
        }

        throw new \LogicException('Los reintentos terminaron sin resultado.');
    }

    private function puedeReintentar(TarifaNoDisponible $e): bool
    {
        return $e->sePuedeReintentar && $e->esperar <= 2;
    }
}
<?php

namespace Tests;

use App\Tarifas\ProveedorDeTarifas;
use App\Tarifas\TarifaNoDisponible;

// Proveedor falso: entrega en orden los resultados que se le dan y cuenta las llamadas.
class TarifasDePrueba implements ProveedorDeTarifas
{
    public int $llamadas = 0;

    /** @param array<int|TarifaNoDisponible> $resultados */
    public function __construct(private array $resultados) {}

    public function valorPorGrado(string $unidad): int
    {
        // Si se acaban los resultados, repite el último.
        $resultado = $this->resultados[$this->llamadas] ?? end($this->resultados);
        $this->llamadas++;

        return $resultado instanceof TarifaNoDisponible ? throw $resultado : $resultado;
    }
}

<?php

namespace App\Tarifas;

// Lo único que el negocio sabe de las tarifas. Si cambia el proveedor, solo cambia la clase que lo cumple.
interface ProveedorDeTarifas
{
    /**
     * Pesos por cada grado de alcohol.
     *
     * @throws TarifaNoDisponible
     */
    public function valorPorGrado(string $unidad): int;
}

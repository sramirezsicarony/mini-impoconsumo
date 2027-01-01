<?php

namespace App\Tarifas;

use RuntimeException;

class TarifaNoDisponible extends RuntimeException
{
    public function __construct(
        string $motivo,
        // Falso si repetir la llamada no serviría de nada, como con una clave incorrecta.
        public readonly bool $sePuedeReintentar = true,
        // Segundos que pidió esperar el proveedor (Retry-After).
        public readonly ?int $esperar = null,
    ) {
        parent::__construct($motivo);
    }
}

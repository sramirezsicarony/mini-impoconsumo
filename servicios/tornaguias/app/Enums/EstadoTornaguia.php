<?php

namespace App\Enums;

enum EstadoTornaguia: string
{
    case Pendiente = 'PENDIENTE';
    case Enviada = 'ENVIADA';
    case Aprobada = 'APROBADA';
    case Rechazada = 'RECHAZADA';

    public function esFinal(): bool
    {
        return $this === self::Aprobada || $this === self::Rechazada;
    }
}

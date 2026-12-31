<?php

namespace App\Enums;

enum EstadoDeclaracion: string
{
    case Borrador = 'BORRADOR';
    case Presentada = 'PRESENTADA';
    case Aprobada = 'APROBADA';
    case Rechazada = 'RECHAZADA';
}

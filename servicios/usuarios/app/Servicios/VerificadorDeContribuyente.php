<?php

namespace App\Servicios;

// Responde si un contribuyente existe. El resto del código no sabe cómo se averigua.
interface VerificadorDeContribuyente
{
    public function existe(int $contribuyenteId): bool;
}

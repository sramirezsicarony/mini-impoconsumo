<?php

namespace App\Contribuyentes;

interface ConsultaDeContribuyentes
{
    public function estaActivo(int $contribuyenteId): bool;
}

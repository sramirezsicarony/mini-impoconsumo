<?php

namespace App\Contribuyentes;

use Illuminate\Support\Facades\Log;

// Provisional: el servicio de Contribuyentes se construye el día 5.
// Responde que sí y lo deja escrito en el log. Se reemplaza en AppServiceProvider.
class ConsultaPendiente implements ConsultaDeContribuyentes
{
    public function estaActivo(int $contribuyenteId): bool
    {
        Log::warning('No se comprobó si el contribuyente está activo', ['contribuyente_id' => $contribuyenteId]);

        return true;
    }
}

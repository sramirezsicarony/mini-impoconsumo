<?php

namespace App\Servicios;

use Illuminate\Support\Facades\Log;

// Provisional: el servicio de Contribuyentes se construye el día 5.
// Acepta cualquier ID y lo deja escrito en el log. Se reemplaza en AppServiceProvider.
class VerificadorPendiente implements VerificadorDeContribuyente
{
    public function existe(int $contribuyenteId): bool
    {
        Log::warning('No se comprobó si el contribuyente existe', ['contribuyente_id' => $contribuyenteId]);

        return true;
    }
}

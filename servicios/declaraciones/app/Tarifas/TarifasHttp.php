<?php

namespace App\Tarifas;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\Http;

// Adaptador: traduce entre la API de tarifas y nuestro código. Hace un solo intento.
class TarifasHttp implements ProveedorDeTarifas
{
    public function valorPorGrado(string $unidad): int
    {
        try {
            $respuesta = Http::baseUrl(config('tarifas.url'))
                ->withHeaders([
                    'X-Api-Key' => config('tarifas.api_key'),
                    'X-Request-Id' => Context::get('solicitud_id'),
                ])
                ->acceptJson()
                ->connectTimeout(config('tarifas.espera_conexion'))
                ->timeout(config('tarifas.espera_respuesta'))
                ->get("/v1/tarifas/{$unidad}");
        } catch (ConnectionException) {
            throw new TarifaNoDisponible('No respondió a tiempo.');
        }

        if ($respuesta->tooManyRequests()) {
            throw new TarifaNoDisponible('Límite de uso (429).', esperar: (int) $respuesta->header('Retry-After') ?: null);
        }

        if ($respuesta->serverError()) {
            throw new TarifaNoDisponible("Error del proveedor ({$respuesta->status()}).");
        }

        $valor = $respuesta->json('valor_por_grado');

        if ($respuesta->failed() || ! is_int($valor) || $valor <= 0) {
            throw new TarifaNoDisponible("Respuesta inesperada ({$respuesta->status()}).", sePuedeReintentar: false);
        }

        return $valor;
    }
}

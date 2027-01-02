<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TornaguiaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'numero' => $this->numero,
            'numero_declaracion' => $this->numero_declaracion,
            'estado' => $this->estado->value,
            'radicado_hacienda' => $this->radicado_hacienda,
            'motivo' => $this->motivo,
            'origen' => $this->origen,
            'destino' => $this->destino,
            'placa_vehiculo' => $this->placa_vehiculo,
            'creada_en' => $this->created_at->timezone(config('app.zona_local'))->toIso8601String(),
            'respondida_en' => $this->respondida_en?->timezone(config('app.zona_local'))->toIso8601String(),
        ];
    }
}

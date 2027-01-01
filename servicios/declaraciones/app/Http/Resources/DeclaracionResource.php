<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DeclaracionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'numero' => $this->numero,
            'estado' => $this->estado->value,
            'nombre_declarante' => $this->nombre_declarante,
            'correo_declarante' => $this->correo_declarante,
            'producto' => $this->producto,
            'fabricante' => $this->fabricante,
            'grado_alcohol' => $this->grado_alcohol,
            'cantidad' => $this->cantidad,
            'unidad' => $this->unidad,
            'origen' => $this->origen,
            'destino' => $this->destino,
            'placa_vehiculo' => $this->placa_vehiculo,
            'impuesto' => $this->impuesto,
            'creada_en' => $this->created_at->timezone(config('app.zona_local'))->toIso8601String(),
            'presentada_en' => $this->presentada_en?->timezone(config('app.zona_local'))->toIso8601String(),
        ];
    }
}

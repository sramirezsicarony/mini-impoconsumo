<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

// Traduce los nombres de Laravel (name, email) a los del contrato. Nunca incluye la contraseña.
class UsuarioResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nombre' => $this->name,
            'correo' => $this->email,
            'rol' => $this->rol->value,
            'contribuyente_id' => $this->contribuyente_id,
        ];
    }
}

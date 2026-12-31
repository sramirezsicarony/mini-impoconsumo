<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class IniciarSesionRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'correo' => ['required', 'email'],
            'contrasena' => ['required', 'string', 'min:8'],
        ];
    }

    public function messages(): array
    {
        return [
            'required' => 'Este campo es obligatorio.',
            'string' => 'Debe ser un texto.',
            'email' => 'Debe ser un correo válido.',
            'min' => 'Debe tener al menos :min caracteres.',
        ];
    }
}

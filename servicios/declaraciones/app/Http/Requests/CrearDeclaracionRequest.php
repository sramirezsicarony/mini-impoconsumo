<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CrearDeclaracionRequest extends FormRequest
{
    // Solo declara un contribuyente. Un funcionario recibe 403.
    public function authorize(): bool
    {
        return $this->attributes->get('usuario')->contribuyenteId !== null;
    }

    public function rules(): array
    {
        // Definición de reglas de validación para los campos de la declaración.
        return [
            'nombre_declarante' => ['required', 'string', 'max:150'],
            'correo_declarante' => ['required', 'email', 'max:255'],
            'producto' => ['required', 'string', 'max:150'],
            'fabricante' => ['required', 'string', 'max:150'],
            'grado_alcohol' => ['required', 'numeric', 'between:0,100'],
            'cantidad' => ['required', 'integer', 'between:1,1000000'],
            'unidad' => ['required', 'in:cajas,botellas,litros'],
            'origen' => ['required', 'string', 'max:200'],
            'destino' => ['required', 'string', 'max:200'],
            'placa_vehiculo' => ['required', 'regex:/^[A-Z]{3}[0-9]{3}$/'],
        ];
    }
    // Definición de mensajes de error personalizados para las reglas de validación.
    public function messages(): array
    {
        return [
            'required' => 'Este campo es obligatorio.',
            'string' => 'Debe ser un texto.',
            'max' => 'No puede tener más de :max caracteres.',
            'email' => 'Debe ser un correo válido.',
            'numeric' => 'Debe ser un número.',
            'integer' => 'Debe ser un número entero.',
            'between' => 'Debe estar entre :min y :max.',
            'unidad.in' => 'Debe ser cajas, botellas o litros.',
            'placa_vehiculo.regex' => 'Debe tener tres letras mayúsculas y tres números, como ABC123.',
        ];
    }
}

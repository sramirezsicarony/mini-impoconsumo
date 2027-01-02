<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\Rol;
use App\Servicios\VerificadorDeContribuyente;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CrearUsuarioRequest extends FormRequest
{
    // Si devuelve false, Laravel responde 403 sin revisar los datos.
    public function authorize(): bool
    {
        return $this->user()->rol === Rol::Funcionario;
    }

    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:150'],
            'correo' => ['required', 'email', 'max:255', 'unique:users,email'],
            'contrasena' => ['required', 'string', 'min:8'],
            'rol' => ['required', Rule::enum(Rol::class)],
            'contribuyente_id' => [
                'bail',
                'required_if:rol,contribuyente',
                'prohibited_if:rol,funcionario',
                'nullable',
                'integer',
                'min:1',
                $this->contribuyenteExiste(...),
            ],
        ];
    }

    private function contribuyenteExiste(string $campo, mixed $valor, Closure $fallar): void
    {
        if (! app(VerificadorDeContribuyente::class)->existe((int) $valor)) {
            $fallar('El contribuyente no existe.');
        }
    }

    public function messages(): array
    {
        return [
            'required' => 'Este campo es obligatorio.',
            'string' => 'Debe ser un texto.',
            'max' => 'No puede tener más de :max caracteres.',
            'email' => 'Debe ser un correo válido.',
            'correo.unique' => 'Ya existe un usuario con este correo.',
            'contrasena.min' => 'Debe tener al menos :min caracteres.',
            'rol' => 'Debe ser contribuyente o funcionario.',
            'integer' => 'Debe ser un número entero.',
            'contribuyente_id.min' => 'Debe ser mayor que cero.',
            'required_if' => 'Es obligatorio para el rol contribuyente.',
            'prohibited_if' => 'Un funcionario no lleva contribuyente asociado.',
        ];
    }
}

<?php

namespace App\Servicios;

use App\Enums\Rol;

// Quien hace la solicitud, según su token. Este servicio no tiene tabla de usuarios.
readonly class UsuarioDelToken
{
    public function __construct(
        public string $id,
        public Rol $rol,
        public ?int $contribuyenteId,
    ) {}

    public function esFuncionario(): bool
    {
        return $this->rol === Rol::Funcionario;
    }
}

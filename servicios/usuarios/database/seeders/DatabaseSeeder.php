<?php

namespace Database\Seeders;

use App\Enums\Rol;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $clave = env('CLAVE_PRUEBA');

        if (! $clave) {
            throw new RuntimeException('Falta USUARIOS_CLAVE_PRUEBA en el archivo .env');
        }

        // Los ID 7, 8 y 9 deben coincidir con los del servicio de Contribuyentes.
        $usuarios = [
            ['Ana Gómez', 'ana@example.com', Rol::Contribuyente, 7],
            ['Pedro Ruiz', 'pedro@example.com', Rol::Contribuyente, 8],
            ['Licores Ejemplo S.A.S.', 'licores@example.com', Rol::Contribuyente, 9],
            ['Funcionario de prueba', 'funcionario@example.com', Rol::Funcionario, null],
        ];

        foreach ($usuarios as [$nombre, $correo, $rol, $contribuyenteId]) {
            // Busca por correo: si existe lo actualiza, si no lo crea.
            User::updateOrCreate(
                ['email' => $correo],
                [
                    'name' => $nombre,
                    'password' => $clave,
                    'rol' => $rol,
                    'contribuyente_id' => $contribuyenteId,
                ],
            );
        }
    }
}

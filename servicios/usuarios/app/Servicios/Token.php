<?php

namespace App\Servicios;

use App\Models\User;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Auth\AuthenticationException;
use RuntimeException;
use stdClass;
use Throwable;

// Firma los tokens y comprueba los que llegan.
class Token
{
    public function emitir(User $usuario): string
    {
        $ahora = now()->timestamp;

        // Cualquiera puede leer estos datos, por eso aquí no va nada secreto.
        $datos = [
            'sub' => (string) $usuario->id,
            'rol' => $usuario->rol->value,
            'contribuyente_id' => $usuario->contribuyente_id,
            'iat' => $ahora,
            'exp' => $ahora + config('jwt.duracion'),
        ];

        return JWT::encode($datos, $this->leer('jwt.llave_privada'), 'RS256');
    }

    public function validar(string $token): stdClass
    {
        $llave = new Key($this->leer('jwt.llave_publica'), 'RS256');

        try {
            // Falla si está vencido, alterado o firmado con otra llave.
            return JWT::decode($token, $llave);
        } catch (Throwable) {
            throw new AuthenticationException;
        }
    }

    private function leer(string $configuracion): string
    {
        $ruta = config($configuracion);

        if (! is_file($ruta)) {
            throw new RuntimeException("No existe {$ruta}. Ejecuta: php artisan llaves:generar");
        }

        return file_get_contents($ruta);
    }
}

<?php

namespace App\Http\Middleware;

use App\Enums\Rol;
use App\Servicios\UsuarioDelToken;
use Closure;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

// El Gateway ya validó el token. Aquí se comprueba otra vez la firma porque de él sale el dueño
// de la declaración, y alguien podría llegar a este servicio sin pasar por el Gateway.
class ExigirToken
{
    public function handle(Request $request, Closure $next): Response
    {
        // Obtiene el token del encabezado Authorization: Bearer <token>
        // Si no hay token, lanza AuthenticationException, que el sistema 
        //convierte en 401.
        $token = $request->bearerToken() ?? throw new AuthenticationException;
        $ruta = config('jwt.llave_publica');

        if (! is_file($ruta)) {
            throw new RuntimeException("No existe la llave pública {$ruta}.");
        }

        $llave = new Key(file_get_contents($ruta), 'RS256');

        try {
            $datos = JWT::decode($token, $llave);
            $usuario = new UsuarioDelToken($datos->sub, Rol::from($datos->rol), $datos->contribuyente_id);
        } catch (Throwable) {
            throw new AuthenticationException;
        }

        // Un contribuyente sin ID asociado no es dueño de nada.
        if (! $usuario->esFuncionario() && $usuario->contribuyenteId === null) {
            throw new AuthenticationException;
        }

        $request->attributes->set('usuario', $usuario);

        return $next($request);
    }
}

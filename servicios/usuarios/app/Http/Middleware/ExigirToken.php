<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Servicios\Token;
use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

// Se ejecuta antes del controlador. Sin un token válido, responde 401.
class ExigirToken
{
    public function __construct(private Token $token) {}

    public function handle(Request $request, Closure $next): Response
    {
        $texto = $request->bearerToken() ?? throw new AuthenticationException;
        $datos = $this->token->validar($texto);

        $usuario = User::find($datos->sub) ?? throw new AuthenticationException;

        // Desde aquí, $request->user() devuelve al dueño del token.
        $request->setUserResolver(fn () => $usuario);

        return $next($request);
    }
}

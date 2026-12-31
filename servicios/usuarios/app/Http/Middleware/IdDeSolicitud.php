<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

// Usa el ID que asignó el Gateway y lo agrega a todos los logs de esta solicitud.
class IdDeSolicitud
{
    public function handle(Request $request, Closure $next): Response
    {
        $id = $request->header('X-Request-Id') ?: 'req-'.Str::uuid();

        Context::add('solicitud_id', $id);

        $respuesta = $next($request);
        $respuesta->headers->set('X-Request-Id', $id);

        return $respuesta;
    }
}

<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

// Usa el ID que asignó el Gateway, lo agrega a todos los logs de esta solicitud
// y al final anota una línea con el resultado.
class IdDeSolicitud
{
    public function handle(Request $request, Closure $next): Response
    {
        $inicio = microtime(true);
        $id = $request->header('X-Request-Id') ?: 'req-'.Str::uuid();

        Context::add('solicitud_id', $id);

        $respuesta = $next($request);
        $respuesta->headers->set('X-Request-Id', $id);

        // No anota la revisión de salud, que no es una solicitud de nadie.
        if (! $request->is('up')) {
            Log::info('Solicitud atendida', [
                'servicio' => 'declaraciones',
                'metodo' => $request->method(),
                'ruta' => $request->path(),
                'codigo' => $respuesta->getStatusCode(),
                'ms' => (int) round((microtime(true) - $inicio) * 1000),
            ]);
        }

        return $respuesta;
    }
}

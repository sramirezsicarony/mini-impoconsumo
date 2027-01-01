<?php

use App\Http\Middleware\IdDeSolicitud;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        //Entradas de rutas para la aplicación.
        // Las rutas web son para la interfaz de usuario y las 
        // rutas api son para la API.
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        // Prefijo para las rutas de la API.
        apiPrefix: 'api/v1',
        commands: __DIR__.'/../routes/console.php',
        // Ruta para la verificación de estado de la aplicación.
        health: '/up',
    )
    // Configuración de middleware y excepciones.
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->prepend(IdDeSolicitud::class);
    })
    // Configuración de excepciones.
    ->withExceptions(function (Exceptions $exceptions): void {
        // Renderizar respuestas JSON para solicitudes de API.
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Mismos mensajes que promete el contrato OpenAPI.
        $exceptions->render(fn (AuthenticationException $e, Request $request) => $request->is('api/*')
            ? response()->json(['message' => 'No autenticado.'], 401)
            : null);

        $exceptions->render(fn (AccessDeniedHttpException $e, Request $request) => $request->is('api/*')
            ? response()->json(['message' => 'No tiene permiso para esta acción.'], 403)
            : null);

        $exceptions->render(fn (ConflictHttpException $e, Request $request) => $request->is('api/*')
            ? response()->json(['message' => $e->getMessage()], 409)
            : null);

        $exceptions->render(fn (NotFoundHttpException $e, Request $request) => $request->is('api/*')
            ? response()->json(['message' => 'No encontrado.'], 404)
            : null);

        $exceptions->render(fn (ValidationException $e, Request $request) => $request->is('api/*')
            ? response()->json(['message' => 'Los datos no son válidos.', 'errors' => $e->errors()], 422)
            : null);
    })->create();

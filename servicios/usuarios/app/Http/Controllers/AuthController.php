<?php

namespace App\Http\Controllers;

use App\Http\Requests\IniciarSesionRequest;
use App\Http\Resources\UsuarioResource;
use App\Models\User;
use App\Servicios\Token;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function login(IniciarSesionRequest $request, Token $token): JsonResponse
    {
        $usuario = User::where('email', $request->validated('correo'))->first();

        // El mismo mensaje en ambos casos, para no revelar qué correos existen.
        if (! $usuario || ! Hash::check($request->validated('contrasena'), $usuario->password)) {
            return response()->json(['message' => 'Credenciales incorrectas.'], 401);
        }

        return response()->json([
            'access_token' => $token->emitir($usuario),
            'token_type' => 'Bearer',
            'expires_in' => config('jwt.duracion'),
        ]);
    }

    public function yo(Request $request): UsuarioResource
    {
        return new UsuarioResource($request->user());
    }
}

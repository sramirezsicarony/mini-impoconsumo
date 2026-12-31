<?php

namespace App\Http\Controllers;

use App\Http\Requests\CrearUsuarioRequest;
use App\Http\Resources\UsuarioResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;

class UsuarioController extends Controller
{
    public function store(CrearUsuarioRequest $request): JsonResponse
    {
        $datos = $request->validated();

        // La contraseña se convierte en hash en el modelo (casts).
        $usuario = User::create([
            'name' => $datos['nombre'],
            'email' => $datos['correo'],
            'password' => $datos['contrasena'],
            'rol' => $datos['rol'],
            'contribuyente_id' => $datos['contribuyente_id'] ?? null,
        ]);

        return (new UsuarioResource($usuario))->response()->setStatusCode(201);
    }
}

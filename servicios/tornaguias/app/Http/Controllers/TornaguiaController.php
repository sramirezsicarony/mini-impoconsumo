<?php

namespace App\Http\Controllers;

use App\Enums\EstadoTornaguia;
use App\Http\Resources\TornaguiaResource;
use App\Models\Tornaguia;
use App\Servicios\UsuarioDelToken;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

// Solo consulta. Las tornaguías se crean al recibir un evento, no por la API.
class TornaguiaController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $filtros = $request->validate([
            'estado' => ['nullable', Rule::enum(EstadoTornaguia::class)],
            'numero_declaracion' => ['nullable', 'string', 'max:20'],
        ], [
            'estado' => 'Debe ser PENDIENTE, ENVIADA, APROBADA o RECHAZADA.',
            'numero_declaracion' => 'Debe ser un número de declaración.',
        ]);

        $usuario = $this->usuario($request);

        $tornaguias = Tornaguia::query()
            // Un contribuyente ve solo las suyas; un funcionario ve todas.
            ->when(! $usuario->esFuncionario(), fn ($consulta) => $consulta->where('contribuyente_id', $usuario->contribuyenteId))
            ->when($filtros['estado'] ?? null, fn ($consulta, $estado) => $consulta->where('estado', $estado))
            ->when($filtros['numero_declaracion'] ?? null, fn ($consulta, $numero) => $consulta->where('numero_declaracion', $numero))
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return TornaguiaResource::collection($tornaguias);
    }

    public function show(Request $request, string $numero): TornaguiaResource
    {
        $tornaguia = Tornaguia::where('numero', $numero)->firstOrFail();
        $usuario = $this->usuario($request);

        if (! $usuario->esFuncionario() && $tornaguia->contribuyente_id !== $usuario->contribuyenteId) {
            throw new AuthorizationException;
        }

        return new TornaguiaResource($tornaguia);
    }

    // Lo dejó ahí el middleware ExigirToken.
    private function usuario(Request $request): UsuarioDelToken
    {
        return $request->attributes->get('usuario');
    }
}

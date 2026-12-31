<?php

namespace App\Http\Controllers;

use App\Enums\EstadoDeclaracion;
use App\Http\Requests\CrearDeclaracionRequest;
use App\Http\Resources\DeclaracionResource;
use App\Models\Declaracion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class DeclaracionController extends Controller
{   
    // Función pública llamada store. Recibe un objeto de tipo
    // CrearDeclaracionRequest
    //que contiene los datos de la declaración a crear.
    // Lo que va después de los dos puntos es lo que devuelve.
    public function store(CrearDeclaracionRequest $request): JsonResponse
    {
    
    // Guarda todo o nada: si un paso falla, se deshacen los demás.
    // "use ($request)" permite usar aquí adentro los datos que envió el usuario.
    $declaracion = DB::transaction(function () use ($request) {
            
        // Crea la declaración en memoria con los datos válidos. Aún no se guarda.
            $declaracion = new Declaracion($request->validated());

            // El sistema le pone el estado BORRADOR
            $declaracion->estado = EstadoDeclaracion::Borrador;

            // La guarda en la base de datos, que le asigna un id
            $declaracion->save();

            // Arma el número: DEC, el año y el id con ceros. Ej: DEC-2026-000015
            $declaracion->numero = sprintf('DEC-%d-%06d', now()->year, $declaracion->id);

            // Guarda otra vez, ahora con el número
            $declaracion->save();

            // Entrega la declaración hacia afuera del "todo o nada"
            return $declaracion;
        });

        // Convierte la declaración en JSON
        return (new DeclaracionResource($declaracion))
            // Prepara la respuesta
            ->response()
            // Le pone el código 201: creada
            ->setStatusCode(201)
            // Agrega la dirección donde se puede consultar
            ->header('Location', "/api/v1/declaraciones/{$declaracion->numero}");
    }
    // Función pública llamada index. Recibe un objeto de tipo Request
    //que contiene los filtros de la consulta.
    // Lo que va después de los dos puntos es lo que devuelve.
    public function index(Request $request): AnonymousResourceCollection
    {
        $filtros = $request->validate(
            ['estado' => ['nullable', Rule::enum(EstadoDeclaracion::class)]],
            ['estado' => 'Debe ser BORRADOR, PRESENTADA, APROBADA o RECHAZADA.'],
        );
        // Busca en la tabla las declaraciones que cumplan con los filtros,
        // ordenadas por id descendente,
        // y las devuelve paginadas de 15 en 15, con la cadena de consulta 
        //que se haya usado para filtrar.
        $declaraciones = Declaracion::query()
            ->when($filtros['estado'] ?? null, fn ($consulta, $estado) => $consulta->where('estado', $estado))
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return DeclaracionResource::collection($declaraciones);
    }

    // Función pública llamada show. Recibe el número identificador
    //de la declaracion ya creada y puesta por el codigo
    //y no en la base de datos, que viene en la dirección web.
    // Lo que va después de los dos puntos es lo que devuelve.
    public function show(string $numero): DeclaracionResource
    {
        // Busca en la tabla la declaración con ese número y trae
        // la primera. Si no hay, falla, y el archivo bootstrap/app.php 
        //se encarga de devolver un 404.
        return new DeclaracionResource(
            Declaracion::where('numero', $numero)->firstOrFail()
        );
    }
}

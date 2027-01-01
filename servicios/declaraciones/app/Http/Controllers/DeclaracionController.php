<?php

namespace App\Http\Controllers;

use App\Enums\EstadoDeclaracion;
use App\Http\Requests\CrearDeclaracionRequest;
use App\Http\Resources\DeclaracionResource;
use App\Models\Declaracion;
use App\Servicios\PresentarDeclaracion;
use App\Servicios\UsuarioDelToken;
use Illuminate\Auth\Access\AuthorizationException;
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

            // El dueño sale del token. Si saliera del formulario, Ana podría poner el ID de Pedro.
            $declaracion->contribuyente_id = $this->usuario($request)->contribuyenteId;

            // La guarda en la base de datos, que le asigna un id
            $declaracion->save();

            // Arma el número: DEC, el año y el id con ceros. Ej: DEC-2026-000015
            $declaracion->numero = sprintf('DEC-%d-%06d', now(config('app.zona_local'))->year, $declaracion->id);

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
        $usuario = $this->usuario($request);

        $declaraciones = Declaracion::query()
            // Un contribuyente ve solo las suyas; un funcionario ve todas.
            ->when(! $usuario->esFuncionario(), fn ($consulta) => $consulta->where('contribuyente_id', $usuario->contribuyenteId))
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
    public function show(Request $request, string $numero): DeclaracionResource
    {
        return new DeclaracionResource($this->buscar($request, $numero));
    }

    // Presenta un borrador: calcula el impuesto y cambia el estado.
    public function presentar(Request $request, string $numero, PresentarDeclaracion $servicio): DeclaracionResource
    {
        // Un funcionario puede ver todas, pero solo el dueño presenta la suya.
        if ($this->usuario($request)->esFuncionario()) {
            throw new AuthorizationException;
        }

        return new DeclaracionResource($servicio->presentar($this->buscar($request, $numero)));
    }

    // Busca en la tabla la declaración con ese número y trae
    // la primera. Si no hay, falla, y el archivo bootstrap/app.php
    // se encarga de devolver un 404. Si es de otra persona, devuelve un 403.
    private function buscar(Request $request, string $numero): Declaracion
    {
        $declaracion = Declaracion::where('numero', $numero)->firstOrFail();
        $usuario = $this->usuario($request);

        if (! $usuario->esFuncionario() && $declaracion->contribuyente_id !== $usuario->contribuyenteId) {
            throw new AuthorizationException;
        }

        return $declaracion;
    }

    // Lo dejó ahí el middleware ExigirToken.
    private function usuario(Request $request): UsuarioDelToken
    {
        return $request->attributes->get('usuario');
    }
}

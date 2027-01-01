<?php

namespace App\Models;

use App\Enums\EstadoDeclaracion;
use Illuminate\Database\Eloquent\Model;

class Declaracion extends Model
{
    protected $table = 'declaraciones';

    // Solo lo que escribe el cliente. Número, dueño, estado e impuesto los pone el sistema.
    protected $fillable = [
        'nombre_declarante',
        'correo_declarante',
        'producto',
        'fabricante',
        'grado_alcohol',
        'cantidad',
        'unidad',
        'origen',
        'destino',
        'placa_vehiculo',
    ];

    protected function casts(): array
    {
        return [
            'estado' => EstadoDeclaracion::class,
            'grado_alcohol' => 'float',
            'cantidad' => 'integer',
            'impuesto' => 'integer',
            'contribuyente_id' => 'integer',
            'presentada_en' => 'datetime',
        ];
    }
}

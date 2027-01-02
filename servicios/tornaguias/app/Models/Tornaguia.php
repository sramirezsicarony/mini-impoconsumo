<?php

namespace App\Models;

use App\Enums\EstadoTornaguia;
use Illuminate\Database\Eloquent\Model;

class Tornaguia extends Model
{
    protected $table = 'tornaguias';

    // Lo que viene en el evento. Número, estado y respuesta los pone el sistema.
    protected $fillable = [
        'numero_declaracion',
        'contribuyente_id',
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
        'impuesto',
    ];

    protected function casts(): array
    {
        return [
            'estado' => EstadoTornaguia::class,
            'contribuyente_id' => 'integer',
            'grado_alcohol' => 'float',
            'cantidad' => 'integer',
            'impuesto' => 'integer',
            'respondida_en' => 'datetime',
        ];
    }
}

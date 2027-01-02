<?php

namespace App\Eventos;

use App\Models\Declaracion;

// Guarda los avisos en la misma base que la declaración. Otro proceso los publica después.
class Outbox
{
    public function declaracionPresentada(Declaracion $declaracion): void
    {
        EventoSaliente::create([
            'tipo' => 'DeclaracionPresentada',
            'solicitud_id' => $declaracion->solicitud_id,
            'datos' => [
                'numero_declaracion' => $declaracion->numero,
                'contribuyente_id' => $declaracion->contribuyente_id,
                'nombre_declarante' => $declaracion->nombre_declarante,
                'correo_declarante' => $declaracion->correo_declarante,
                'resumen' => sprintf(
                    'Declaración %s de %s: %d %s de %s',
                    $declaracion->numero,
                    $declaracion->nombre_declarante,
                    $declaracion->cantidad,
                    $declaracion->unidad,
                    $declaracion->producto,
                ),
                'producto' => $declaracion->producto,
                'fabricante' => $declaracion->fabricante,
                'grado_alcohol' => $declaracion->grado_alcohol,
                'cantidad' => $declaracion->cantidad,
                'unidad' => $declaracion->unidad,
                'origen' => $declaracion->origen,
                'destino' => $declaracion->destino,
                'placa_vehiculo' => $declaracion->placa_vehiculo,
                'impuesto' => $declaracion->impuesto,
            ],
        ]);
    }
}

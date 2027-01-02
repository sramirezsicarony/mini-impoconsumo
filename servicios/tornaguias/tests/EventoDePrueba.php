<?php

namespace Tests;

use Illuminate\Support\Str;

trait EventoDePrueba
{
    protected function evento(array $cambios = []): array
    {
        return [
            'id' => (string) Str::uuid(),
            'tipo' => 'DeclaracionPresentada',
            'solicitud_id' => 'req-789',
            'datos' => array_merge([
                'numero_declaracion' => 'DEC-2026-000015', 'contribuyente_id' => 7,
                'nombre_declarante' => 'Ana Gómez', 'correo_declarante' => 'ana@example.com',
                'resumen' => 'Declaración DEC-2026-000015 de Ana Gómez: 100 cajas de Cerveza',
                'producto' => 'Cerveza', 'fabricante' => 'Cervecería', 'grado_alcohol' => 4.5,
                'cantidad' => 100, 'unidad' => 'cajas', 'origen' => 'Armenia', 'destino' => 'Pereira',
                'placa_vehiculo' => 'ABC123', 'impuesto' => 249750,
            ], $cambios),
        ];
    }
}

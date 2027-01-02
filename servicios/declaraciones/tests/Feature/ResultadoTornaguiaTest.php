<?php

namespace Tests\Feature;

use App\Enums\EstadoDeclaracion;
use App\Models\Declaracion;
use App\Servicios\ActualizarDeclaracion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ResultadoTornaguiaTest extends TestCase
{
    use RefreshDatabase;

    private function declaracion(EstadoDeclaracion $estado): Declaracion
    {
        $declaracion = new Declaracion([
            'nombre_declarante' => 'Ana', 'correo_declarante' => 'ana@example.com', 'producto' => 'Cerveza',
            'fabricante' => 'Cervecería', 'grado_alcohol' => 4.5, 'cantidad' => 100, 'unidad' => 'cajas',
            'origen' => 'Armenia', 'destino' => 'Pereira', 'placa_vehiculo' => 'ABC123',
        ]);
        $declaracion->numero = 'DEC-1';
        $declaracion->estado = $estado;
        $declaracion->save();

        return $declaracion;
    }

    private function recibir(string $tipo): void
    {
        (new ActualizarDeclaracion)->desdeEvento(['id' => 'e1', 'tipo' => $tipo, 'datos' => ['numero_declaracion' => 'DEC-1']]);
    }

    public function test_aprueba_o_rechaza_la_declaracion(): void
    {
        $declaracion = $this->declaracion(EstadoDeclaracion::Presentada);
        $this->recibir('TornaguiaAprobada');
        $this->assertSame(EstadoDeclaracion::Aprobada, $declaracion->refresh()->estado);

        Declaracion::query()->update(['estado' => 'PRESENTADA']);
        $this->recibir('TornaguiaRechazada');
        $this->assertSame(EstadoDeclaracion::Rechazada, $declaracion->refresh()->estado);
    }

    public function test_un_aviso_repetido_o_atrasado_no_cambia_el_resultado(): void
    {
        $declaracion = $this->declaracion(EstadoDeclaracion::Presentada);

        $this->recibir('TornaguiaAprobada');
        $this->recibir('TornaguiaAprobada');
        $this->recibir('TornaguiaRechazada');

        $this->assertSame(EstadoDeclaracion::Aprobada, $declaracion->refresh()->estado);
    }
}

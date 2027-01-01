<?php

namespace Tests\Feature;

use App\Contribuyentes\ConsultaDeContribuyentes;
use App\Enums\EstadoDeclaracion;
use App\Models\Declaracion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Tests\ConToken;
use Tests\TestCase;

class PresentarTest extends TestCase
{
    use ConToken, RefreshDatabase;

    private const URL = '/api/v1/declaraciones/DEC-1/presentar';

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        Sleep::fake();

        $declaracion = new Declaracion([
            'nombre_declarante' => 'Ana Gómez', 'correo_declarante' => 'ana@example.com',
            'producto' => 'Cerveza', 'fabricante' => 'Cervecería', 'grado_alcohol' => 4.5, 'cantidad' => 100,
            'unidad' => 'cajas', 'origen' => 'Armenia', 'destino' => 'Pereira', 'placa_vehiculo' => 'ABC123',
        ]);
        $declaracion->numero = 'DEC-1';
        $declaracion->estado = EstadoDeclaracion::Borrador;
        $declaracion->contribuyente_id = 7;
        $declaracion->save();

        $this->entrarComoContribuyente(7);
    }

    public function test_presenta_y_calcula_el_impuesto(): void
    {
        Http::fake(['*/v1/tarifas/cajas' => Http::response(['valor_por_grado' => 555])]);

        // 4,5 grados x 100 cajas x 555 pesos
        $this->postJson(self::URL)->assertOk()
            ->assertJsonPath('data.estado', 'PRESENTADA')
            ->assertJsonPath('data.impuesto', 249750);
    }

    public function test_no_se_presenta_dos_veces(): void
    {
        Http::fake(['*' => Http::response(['valor_por_grado' => 555])]);

        $this->postJson(self::URL)->assertOk();
        $this->postJson(self::URL)->assertConflict()->assertExactJson(['message' => 'La declaración ya fue presentada.']);
    }

    public function test_un_contribuyente_inactivo_no_presenta(): void
    {
        $this->mock(ConsultaDeContribuyentes::class)->shouldReceive('estaActivo')->with(7)->andReturnFalse();

        $this->postJson(self::URL)->assertConflict()->assertExactJson(['message' => 'El contribuyente está inactivo.']);
        $this->assertSame(EstadoDeclaracion::Borrador, Declaracion::first()->estado);
    }

    public function test_si_tarifas_falla_queda_presentada_y_se_calcula_despues(): void
    {
        $tarifasFalla = true;
        Http::fake(function () use (&$tarifasFalla) {
            return $tarifasFalla ? Http::response(status: 500) : Http::response(['valor_por_grado' => 555]);
        });

        $this->postJson(self::URL)->assertOk()
            ->assertJsonPath('data.estado', 'PRESENTADA')
            ->assertJsonPath('data.impuesto', null);

        $this->artisan('declaraciones:calcular-pendientes');
        $this->assertNull(Declaracion::first()->impuesto);

        $tarifasFalla = false;
        $this->artisan('declaraciones:calcular-pendientes');
        $this->assertSame(249750, Declaracion::first()->impuesto);
    }

    public function test_resiste_demora_limite_y_respuesta_inesperada(): void
    {
        foreach ([Http::failedConnection(), Http::response(status: 429, headers: ['Retry-After' => '5']), Http::response(['otra' => 'cosa'])] as $falla) {
            Declaracion::query()->update(['estado' => 'BORRADOR', 'impuesto' => null]);
            Http::swap(new Factory);
            Http::fake(['*' => $falla]);

            $this->postJson(self::URL)->assertOk()->assertJsonPath('data.impuesto', null);
        }
    }
}

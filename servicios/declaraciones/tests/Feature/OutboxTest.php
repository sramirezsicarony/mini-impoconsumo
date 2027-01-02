<?php

namespace Tests\Feature;

use App\Enums\EstadoDeclaracion;
use App\Eventos\EventoSaliente;
use App\Eventos\Outbox;
use App\Models\Declaracion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use RuntimeException;
use Tests\ConToken;
use Tests\TestCase;

class OutboxTest extends TestCase
{
    use ConToken, RefreshDatabase;

    private const URL = '/api/v1/declaraciones/DEC-1/presentar';

    protected function setUp(): void
    {
        parent::setUp();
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

        $this->entrarComoContribuyente(7)->withHeader('X-Request-Id', 'req-789');
    }

    public function test_al_presentar_guarda_el_aviso_con_sus_datos(): void
    {
        Http::fake(['*' => Http::response(['valor_por_grado' => 555])]);

        $this->postJson(self::URL)->assertOk();

        $evento = EventoSaliente::sole();
        $this->assertSame('DeclaracionPresentada', $evento->tipo);
        $this->assertSame('req-789', $evento->solicitud_id);
        $this->assertSame(7, $evento->datos['contribuyente_id']);
        $this->assertSame(249750, $evento->datos['impuesto']);
        $this->assertNull($evento->publicado_en);
    }

    public function test_sin_tarifa_no_avisa_y_avisa_cuando_ya_hay_impuesto(): void
    {
        $tarifasFalla = true;
        Http::fake(function () use (&$tarifasFalla) {
            return $tarifasFalla ? Http::response(status: 500) : Http::response(['valor_por_grado' => 555]);
        });

        $this->postJson(self::URL)->assertOk();
        $this->assertSame(0, EventoSaliente::count());

        $tarifasFalla = false;
        $this->artisan('declaraciones:calcular-pendientes');

        // Conserva el ID de la solicitud original, aunque el cálculo fue después.
        $this->assertSame('req-789', EventoSaliente::sole()->solicitud_id);
    }

    public function test_presentar_dos_veces_guarda_un_solo_aviso(): void
    {
        Http::fake(['*' => Http::response(['valor_por_grado' => 555])]);

        $this->postJson(self::URL)->assertOk();
        $this->postJson(self::URL)->assertConflict();

        $this->assertSame(1, EventoSaliente::count());
    }

    public function test_si_no_se_puede_guardar_el_aviso_tampoco_se_presenta(): void
    {
        Http::fake(['*' => Http::response(['valor_por_grado' => 555])]);
        $this->mock(Outbox::class)->shouldReceive('declaracionPresentada')->once()->andThrow(new RuntimeException('Falla'));

        $this->postJson(self::URL)->assertServerError();

        // O se guardan los dos, o ninguno.
        $this->assertSame(EstadoDeclaracion::Borrador, Declaracion::first()->estado);
    }
}

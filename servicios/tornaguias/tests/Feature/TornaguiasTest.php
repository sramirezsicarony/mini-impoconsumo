<?php

namespace Tests\Feature;

use App\Enums\EstadoTornaguia;
use App\Eventos\EventoSaliente;
use App\Models\Tornaguia;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\ConToken;
use Tests\TestCase;

class TornaguiasTest extends TestCase
{
    use ConToken, RefreshDatabase;

    private function tornaguiaDe(int $contribuyenteId, string $numero): Tornaguia
    {
        $tornaguia = new Tornaguia([
            'numero_declaracion' => "DEC-{$numero}", 'contribuyente_id' => $contribuyenteId,
            'nombre_declarante' => 'Prueba', 'correo_declarante' => 'prueba@example.com',
            'producto' => 'Cerveza', 'fabricante' => 'Cervecería', 'grado_alcohol' => 4.5, 'cantidad' => 100,
            'unidad' => 'cajas', 'origen' => 'Armenia', 'destino' => 'Pereira', 'placa_vehiculo' => 'ABC123',
            'impuesto' => 249750,
        ]);
        $tornaguia->numero = $numero;
        $tornaguia->estado = EstadoTornaguia::Pendiente;
        $tornaguia->solicitud_id = 'req-789';
        $tornaguia->save();

        return $tornaguia;
    }

    public function test_exige_token(): void
    {
        $this->getJson('/api/v1/tornaguias')->assertUnauthorized();
    }

    public function test_cada_quien_ve_solo_las_suyas_y_el_funcionario_todas(): void
    {
        $this->tornaguiaDe(7, 'TOR-ANA');
        $this->tornaguiaDe(8, 'TOR-PEDRO');

        $this->entrarComoContribuyente(7);
        $this->getJson('/api/v1/tornaguias')->assertJsonCount(1, 'data')->assertJsonPath('data.0.numero', 'TOR-ANA');
        $this->getJson('/api/v1/tornaguias/TOR-ANA')->assertOk();
        $this->getJson('/api/v1/tornaguias/TOR-PEDRO')->assertForbidden();
        $this->getJson('/api/v1/tornaguias/TOR-OTRA')->assertNotFound();

        $this->entrarComoFuncionario();
        $this->getJson('/api/v1/tornaguias')->assertJsonCount(2, 'data');
        $this->getJson('/api/v1/tornaguias?numero_declaracion=DEC-TOR-PEDRO')->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/tornaguias?estado=OTRO')->assertUnprocessable();
    }

    public function test_al_resolver_guarda_el_resultado_y_un_solo_aviso(): void
    {
        $tornaguia = $this->tornaguiaDe(7, 'TOR-1');

        $this->artisan('tornaguias:resolver', ['numero' => 'TOR-1', 'resultado' => 'aprobar'])->assertSuccessful();
        // Un resultado no se cambia después.
        $this->artisan('tornaguias:resolver', ['numero' => 'TOR-1', 'resultado' => 'rechazar'])->assertSuccessful();

        $this->assertSame(EstadoTornaguia::Aprobada, $tornaguia->refresh()->estado);

        $evento = EventoSaliente::sole();
        $this->assertSame('TornaguiaAprobada', $evento->tipo);
        $this->assertSame('req-789', $evento->solicitud_id);
        $this->assertSame('DEC-TOR-1', $evento->datos['numero_declaracion']);
    }

    public function test_el_comando_avisa_si_los_datos_estan_mal(): void
    {
        $this->artisan('tornaguias:resolver', ['numero' => 'TOR-9', 'resultado' => 'aprobar'])->assertFailed();
        $this->artisan('tornaguias:resolver', ['numero' => 'TOR-9', 'resultado' => 'otra-cosa'])->assertFailed();
    }
}

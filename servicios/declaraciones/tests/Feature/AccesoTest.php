<?php

namespace Tests\Feature;

use App\Enums\EstadoDeclaracion;
use App\Models\Declaracion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\Log;
use Tests\ConToken;
use Tests\TestCase;

class AccesoTest extends TestCase
{
    use ConToken, RefreshDatabase;

    private function declaracionDe(int $contribuyenteId, string $numero): Declaracion
    {
        $declaracion = new Declaracion([
            'nombre_declarante' => 'Prueba', 'correo_declarante' => 'prueba@example.com',
            'producto' => 'Cerveza', 'fabricante' => 'Cervecería', 'grado_alcohol' => 4.5, 'cantidad' => 100,
            'unidad' => 'cajas', 'origen' => 'Armenia', 'destino' => 'Pereira', 'placa_vehiculo' => 'ABC123',
        ]);
        $declaracion->numero = $numero;
        $declaracion->estado = EstadoDeclaracion::Borrador;
        $declaracion->contribuyente_id = $contribuyenteId;
        $declaracion->save();

        return $declaracion;
    }

    public function test_sin_token_o_con_token_malo_responde_401(): void
    {
        $this->token('contribuyente', 7);
        $this->getJson('/api/v1/declaraciones')->assertUnauthorized()->assertExactJson(['message' => 'No autenticado.']);

        $vencido = $this->token('contribuyente', 7, dura: -10);
        $falso = $this->token('funcionario', null, llave: $this->crearLlaves());

        foreach ([$vencido, $falso, 'cualquier-cosa'] as $token) {
            $this->withToken($token)->getJson('/api/v1/declaraciones')->assertUnauthorized();
        }
    }

    public function test_ana_no_puede_ver_la_declaracion_de_pedro(): void
    {
        $this->declaracionDe(7, 'DE-ANA');
        $this->declaracionDe(8, 'DE-PEDRO');

        $this->entrarComoContribuyente(7);
        $this->getJson('/api/v1/declaraciones/DE-ANA')->assertOk();
        $this->getJson('/api/v1/declaraciones/DE-PEDRO')->assertForbidden()
            ->assertExactJson(['message' => 'No tiene permiso para esta acción.']);
        $this->getJson('/api/v1/declaraciones')->assertJsonCount(1, 'data')->assertJsonPath('data.0.numero', 'DE-ANA');
    }

    public function test_un_funcionario_ve_todas_pero_no_declara(): void
    {
        $this->declaracionDe(7, 'DE-ANA');
        $this->declaracionDe(8, 'DE-PEDRO');

        $this->entrarComoFuncionario();
        $this->getJson('/api/v1/declaraciones')->assertJsonCount(2, 'data');
        $this->postJson('/api/v1/declaraciones', [])->assertForbidden();
        $this->postJson('/api/v1/declaraciones/DE-ANA/presentar')->assertForbidden();
    }

    public function test_el_dueno_sale_del_token_y_no_del_formulario(): void
    {
        $datos = $this->declaracionDe(8, 'MODELO')->only((new Declaracion)->getFillable());

        $this->entrarComoContribuyente(7)
            ->postJson('/api/v1/declaraciones', [...$datos, 'contribuyente_id' => 8])
            ->assertCreated();

        $this->assertSame(7, Declaracion::latest('id')->first()->contribuyente_id);
    }

    public function test_anota_cada_solicitud_con_su_id(): void
    {
        Log::spy();

        $this->withHeader('X-Request-Id', 'req-789')->getJson('/api/v1/declaraciones')->assertUnauthorized();

        Log::shouldHaveReceived('info')
            ->withArgs(fn ($mensaje, $datos) => $datos['codigo'] === 401 && $datos['servicio'] === 'declaraciones')
            ->once();
        $this->assertSame('req-789', Context::get('solicitud_id'));
    }
}

<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\ConToken;
use Tests\TestCase;

class DeclaracionTest extends TestCase
{
    // Crea las tablas vacías antes de cada prueba, en una base en memoria.
    use ConToken, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->entrarComoContribuyente(7);
    }

    private function datosValidos(array $cambios = []): array
    {
        return array_merge([
            'nombre_declarante' => 'Ana Gómez',
            'correo_declarante' => 'ana@example.com',
            'producto' => 'Cerveza Ejemplo',
            'fabricante' => 'Cervecería Ejemplo S.A.',
            'grado_alcohol' => 4.5,
            'cantidad' => 100,
            'unidad' => 'cajas',
            'origen' => 'Armenia, Quindío',
            'destino' => 'Pereira, Risaralda',
            'placa_vehiculo' => 'ABC123',
        ], $cambios);
    }

    public function test_usa_la_base_de_pruebas_y_no_la_real(): void
    {
        $this->assertSame('sqlite', config('database.default'));
    }

    public function test_crea_una_declaracion_en_borrador(): void
    {
        $this->postJson('/api/v1/declaraciones', $this->datosValidos())
            ->assertCreated()
            ->assertJsonPath('data.numero', 'DEC-'.now('America/Bogota')->year.'-000001')
            ->assertJsonPath('data.estado', 'BORRADOR')
            ->assertJsonPath('data.impuesto', null);

        $this->assertDatabaseCount('declaraciones', 1);
    }

    public function test_usa_la_hora_de_colombia(): void
    {
        // En UTC ya es 2027, pero en Colombia todavía son las 8 p. m. del 31 de diciembre.
        $this->travelTo('2027-01-01 01:00:00');

        $respuesta = $this->postJson('/api/v1/declaraciones', $this->datosValidos());

        $respuesta->assertJsonPath('data.numero', 'DEC-2026-000001')
            ->assertJsonPath('data.creada_en', '2026-12-31T20:00:00-05:00');
    }

    public function test_rechaza_datos_invalidos(): void
    {
        $this->postJson('/api/v1/declaraciones', $this->datosValidos(['cantidad' => 0, 'producto' => '']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['cantidad', 'producto']);

        $this->assertDatabaseCount('declaraciones', 0);
    }

    public function test_consulta_una_declaracion(): void
    {
        $numero = $this->postJson('/api/v1/declaraciones', $this->datosValidos())->json('data.numero');

        $this->getJson("/api/v1/declaraciones/{$numero}")
            ->assertOk()
            ->assertJsonPath('data.producto', 'Cerveza Ejemplo');
    }

    public function test_lista_y_filtra_por_estado(): void
    {
        $this->postJson('/api/v1/declaraciones', $this->datosValidos());

        $this->getJson('/api/v1/declaraciones?estado=BORRADOR')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/declaraciones?estado=APROBADA')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/v1/declaraciones?estado=OTRO')->assertUnprocessable();
    }

    public function test_ignora_el_estado_y_el_impuesto_que_envia_el_cliente(): void
    {
        $this->postJson('/api/v1/declaraciones', $this->datosValidos([
            'estado' => 'APROBADA', 
            'impuesto' => 1,    
        ]))
            ->assertCreated()
            ->assertJsonPath('data.estado', 'BORRADOR')   
            ->assertJsonPath('data.impuesto', null);
    }
}

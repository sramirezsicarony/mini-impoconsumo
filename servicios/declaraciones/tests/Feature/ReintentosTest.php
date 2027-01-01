<?php

namespace Tests\Feature;

use App\Tarifas\TarifaNoDisponible;
use App\Tarifas\TarifasConReintentos;
use Illuminate\Support\Sleep;
use Tests\TarifasDePrueba;
use Tests\TestCase;

class ReintentosTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Sleep::fake(); // Las esperas no son reales, para que la prueba sea rápida.
    }

    private function esperarFalla(TarifasDePrueba $proveedor): void
    {
        try {
            (new TarifasConReintentos($proveedor))->valorPorGrado('cajas');
        } catch (TarifaNoDisponible) {
            return;
        }
        $this->fail('Debía lanzar TarifaNoDisponible.');
    }

    public function test_si_responde_a_la_primera_no_reintenta(): void
    {
        $proveedor = new TarifasDePrueba([555]);

        $this->assertSame(555, (new TarifasConReintentos($proveedor))->valorPorGrado('cajas'));
        $this->assertSame(1, $proveedor->llamadas);
        Sleep::assertNeverSlept();
    }

    public function test_se_recupera_si_el_segundo_intento_funciona(): void
    {
        $proveedor = new TarifasDePrueba([new TarifaNoDisponible('500'), 555]);

        $this->assertSame(555, (new TarifasConReintentos($proveedor))->valorPorGrado('cajas'));
        $this->assertSame(2, $proveedor->llamadas);
    }

    public function test_se_rinde_despues_de_tres_intentos(): void
    {
        $proveedor = new TarifasDePrueba([new TarifaNoDisponible('500')]);

        $this->esperarFalla($proveedor);
        $this->assertSame(3, $proveedor->llamadas);
        Sleep::assertSleptTimes(2);
    }

    public function test_cada_espera_es_mas_larga_que_la_anterior(): void
    {
        $esperas = [];
        Sleep::whenFakingSleep(function ($duracion) use (&$esperas) {
            $esperas[] = $duracion->totalMilliseconds;
        });

        $this->esperarFalla(new TarifasDePrueba([new TarifaNoDisponible('500')]));

        $this->assertCount(2, $esperas);
        $this->assertGreaterThan($esperas[0], $esperas[1]);
    }

    public function test_no_insiste_si_reintentar_no_sirve(): void
    {
        $proveedor = new TarifasDePrueba([new TarifaNoDisponible('Clave incorrecta', sePuedeReintentar: false)]);

        $this->esperarFalla($proveedor);
        $this->assertSame(1, $proveedor->llamadas);
    }

    public function test_respeta_el_tiempo_que_pide_el_proveedor(): void
    {
        // Pide 1 segundo: se espera ese tiempo o más.
        $espera = 0;
        Sleep::whenFakingSleep(function ($duracion) use (&$espera) {
            $espera = $duracion->totalMilliseconds;
        });
        $proveedor = new TarifasDePrueba([new TarifaNoDisponible('429', esperar: 1), 555]);
        $this->assertSame(555, (new TarifasConReintentos($proveedor))->valorPorGrado('cajas'));
        $this->assertGreaterThanOrEqual(1000, $espera);

        // Pide 30 segundos: es demasiado para dejar a Ana esperando, así que se rinde enseguida.
        $proveedor = new TarifasDePrueba([new TarifaNoDisponible('429', esperar: 30)]);
        $this->esperarFalla($proveedor);
        $this->assertSame(1, $proveedor->llamadas);
    }
}

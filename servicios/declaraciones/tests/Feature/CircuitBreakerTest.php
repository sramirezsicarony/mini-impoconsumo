<?php

namespace Tests\Feature;

use App\Tarifas\TarifaNoDisponible;
use App\Tarifas\TarifasConCircuitBreaker;
use Tests\TarifasDePrueba;
use Tests\TestCase;

class CircuitBreakerTest extends TestCase
{
    private function llamar(TarifasDePrueba $proveedor, int $veces = 1): void
    {
        for ($i = 0; $i < $veces; $i++) {
            try {
                (new TarifasConCircuitBreaker($proveedor))->valorPorGrado('cajas');
            } catch (TarifaNoDisponible) {
                // Se espera que falle.
            }
        }
    }

    public function test_cerrado_deja_pasar_la_llamada(): void
    {
        $this->assertSame(555, (new TarifasConCircuitBreaker(new TarifasDePrueba([555])))->valorPorGrado('cajas'));
    }

    public function test_despues_de_tres_fallas_deja_de_llamar(): void
    {
        $proveedor = new TarifasDePrueba([new TarifaNoDisponible('500')]);

        $this->llamar($proveedor, veces: 10);

        $this->assertSame(3, $proveedor->llamadas);
    }

    public function test_abierto_tambien_lanza_tarifa_no_disponible(): void
    {
        $proveedor = new TarifasDePrueba([new TarifaNoDisponible('500')]);
        $this->llamar($proveedor, veces: 3);

        $this->expectException(TarifaNoDisponible::class);
        (new TarifasConCircuitBreaker($proveedor))->valorPorGrado('cajas');
    }

    public function test_un_exito_borra_las_fallas_anteriores(): void
    {
        $falla = new TarifaNoDisponible('500');
        $proveedor = new TarifasDePrueba([$falla, $falla, 555, $falla, $falla, 555]);

        $this->llamar($proveedor, veces: 6);

        // Nunca hubo tres fallas seguidas, así que no dejó de llamar.
        $this->assertSame(6, $proveedor->llamadas);
    }

    public function test_pasados_30_segundos_prueba_otra_vez_y_se_cierra(): void
    {
        $falla = new TarifaNoDisponible('500');
        $proveedor = new TarifasDePrueba([$falla, $falla, $falla, 555]);
        $this->llamar($proveedor, veces: 3);

        $this->travel(31)->seconds();

        $this->assertSame(555, (new TarifasConCircuitBreaker($proveedor))->valorPorGrado('cajas'));
        $this->llamar($proveedor, veces: 2);
        $this->assertSame(6, $proveedor->llamadas);
    }

    public function test_si_la_prueba_falla_se_abre_de_inmediato(): void
    {
        $proveedor = new TarifasDePrueba([new TarifaNoDisponible('500')]);
        $this->llamar($proveedor, veces: 3);

        $this->travel(31)->seconds();
        $this->llamar($proveedor, veces: 5);

        // Solo una llamada de prueba, no otras tres.
        $this->assertSame(4, $proveedor->llamadas);
    }
}

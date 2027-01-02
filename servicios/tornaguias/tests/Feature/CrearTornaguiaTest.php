<?php

namespace Tests\Feature;

use App\Models\Tornaguia;
use App\Servicios\CrearTornaguia;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\EventoDePrueba;
use Tests\TestCase;
use Throwable;

class CrearTornaguiaTest extends TestCase
{
    use EventoDePrueba, RefreshDatabase;

    public function test_usa_la_base_de_pruebas_y_no_la_real(): void
    {
        $this->assertSame('sqlite', config('database.default'));
    }

    public function test_crea_la_tornaguia_con_los_datos_del_aviso(): void
    {
        app(CrearTornaguia::class)->desdeEvento($this->evento());

        $tornaguia = Tornaguia::sole();
        $this->assertSame('PENDIENTE', $tornaguia->estado->value);
        $this->assertMatchesRegularExpression('/^TOR-\d{4}-000001$/', $tornaguia->numero);
        $this->assertSame('DEC-2026-000015', $tornaguia->numero_declaracion);
        $this->assertSame('req-789', $tornaguia->solicitud_id);
    }

    public function test_el_mismo_aviso_dos_veces_crea_una_sola_tornaguia(): void
    {
        $evento = $this->evento();

        app(CrearTornaguia::class)->desdeEvento($evento);
        app(CrearTornaguia::class)->desdeEvento($evento);

        $this->assertSame(1, Tornaguia::count());
    }

    public function test_anota_el_aviso_que_ya_atendio(): void
    {
        $evento = $this->evento();

        app(CrearTornaguia::class)->desdeEvento($evento);

        $this->assertSame([$evento['id']], DB::table('eventos_procesados')->pluck('evento_id')->all());
    }

    public function test_si_falla_al_crear_no_deja_el_aviso_como_atendido(): void
    {
        $incompleto = $this->evento();
        unset($incompleto['datos']['producto']);

        try {
            app(CrearTornaguia::class)->desdeEvento($incompleto);
            $this->fail('Debía fallar.');
        } catch (Throwable) {
            // Si quedara anotado, el siguiente intento lo saltaría y la tornaguía nunca se crearía.
            $this->assertSame(0, DB::table('eventos_procesados')->count());
        }
    }

    public function test_avisos_de_declaraciones_distintas_crean_una_cada_uno(): void
    {
        app(CrearTornaguia::class)->desdeEvento($this->evento());
        app(CrearTornaguia::class)->desdeEvento($this->evento(['numero_declaracion' => 'DEC-2026-000016']));

        $this->assertSame(2, Tornaguia::count());
    }
}

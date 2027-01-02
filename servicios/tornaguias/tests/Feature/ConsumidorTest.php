<?php

namespace Tests\Feature;

use App\Eventos\Consumidor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Sleep;
use Mockery;
use PhpAmqpLib\Message\AMQPMessage;
use RuntimeException;
use Tests\TestCase;

class ConsumidorTest extends TestCase
{
    use RefreshDatabase;

    private const EVENTO = '{"id":"e1","tipo":"Prueba","datos":{}}';

    private function mensaje(string $cuerpo): AMQPMessage
    {
        return Mockery::mock(AMQPMessage::class.'[ack,nack]', [$cuerpo]);
    }

    public function test_confirma_el_mensaje_solo_si_se_proceso(): void
    {
        $mensaje = $this->mensaje(self::EVENTO);
        $mensaje->shouldReceive('ack')->once();

        app(Consumidor::class)->atender($mensaje, function (array $evento) {
            $this->assertSame('e1', $evento['id']);
        });
    }

    public function test_tras_tres_fallas_lo_manda_a_la_cola_de_fallidos(): void
    {
        Sleep::fake();
        $mensaje = $this->mensaje(self::EVENTO);
        $mensaje->shouldReceive('nack')->once()->with(false);
        $intentos = 0;

        app(Consumidor::class)->atender($mensaje, function () use (&$intentos) {
            $intentos++;
            throw new RuntimeException('Falla');
        });

        $this->assertSame(3, $intentos);
    }

    public function test_un_mensaje_ilegible_va_directo_a_fallidos(): void
    {
        $mensaje = $this->mensaje('esto no es JSON');
        $mensaje->shouldReceive('nack')->once()->with(false);

        app(Consumidor::class)->atender($mensaje, fn () => $this->fail('No debía procesarse.'));
    }
}

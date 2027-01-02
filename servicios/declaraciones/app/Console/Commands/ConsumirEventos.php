<?php

namespace App\Console\Commands;

use App\Eventos\Consumidor;
use App\Servicios\ActualizarDeclaracion;
use Illuminate\Console\Command;

class ConsumirEventos extends Command
{
    protected $signature = 'eventos:consumir';

    protected $description = 'Recibe los avisos de Tornaguías y actualiza las declaraciones';

    public function handle(Consumidor $consumidor, ActualizarDeclaracion $servicio): int
    {
        $this->info('Esperando eventos...');
        $consumidor->escuchar($servicio->desdeEvento(...));

        return self::FAILURE;
    }
}

<?php

namespace App\Console\Commands;

use App\Eventos\Consumidor;
use App\Servicios\CrearTornaguia;
use Illuminate\Console\Command;

class ConsumirEventos extends Command
{
    protected $signature = 'eventos:consumir';

    protected $description = 'Recibe los avisos de Declaraciones y crea las tornaguías';

    public function handle(Consumidor $consumidor, CrearTornaguia $servicio): int
    {
        $this->info('Esperando eventos...');
        $consumidor->escuchar($servicio->desdeEvento(...));

        return self::FAILURE;
    }
}

<?php

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

// Lleva los avisos guardados en outbox hacia RabbitMQ.
// Se ejecuta dentro del mismo proceso para que sus registros salgan por "docker compose logs".
Schedule::call(fn () => Artisan::call('eventos:publicar'))
    ->name('publicar-eventos')
    ->everyFiveSeconds();

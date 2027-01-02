<?php

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

// Se ejecutan dentro del mismo proceso para que sus registros salgan por "docker compose logs".

// Procesa cada minuto lo que quedó pendiente.
// El 5 son minutos: si el proceso se cae a la mitad, no deja la tarea bloqueada todo el día.
Schedule::call(fn () => Artisan::call('declaraciones:calcular-pendientes'))
    ->name('calcular-pendientes')
    ->everyMinute()
    ->withoutOverlapping(5);

// Lleva los avisos guardados en outbox hacia RabbitMQ.
Schedule::call(fn () => Artisan::call('eventos:publicar'))
    ->name('publicar-eventos')
    ->everyFiveSeconds();

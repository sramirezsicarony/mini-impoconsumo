<?php

use Illuminate\Support\Facades\Schedule;

// Procesa cada minuto lo que quedó pendiente.
Schedule::command('declaraciones:calcular-pendientes')->everyMinute()->withoutOverlapping();

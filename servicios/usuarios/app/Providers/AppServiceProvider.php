<?php

namespace App\Providers;

use App\Servicios\VerificadorDeContribuyente;
use App\Servicios\VerificadorPendiente;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // El día 5 se cambia por el que pregunta a Contribuyentes por REST.
        $this->app->bind(VerificadorDeContribuyente::class, VerificadorPendiente::class);
    }

    public function boot(): void
    {
        //
    }
}

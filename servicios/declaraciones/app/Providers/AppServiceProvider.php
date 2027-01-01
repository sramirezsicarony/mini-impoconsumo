<?php

namespace App\Providers;

use App\Contribuyentes\ConsultaDeContribuyentes;
use App\Contribuyentes\ConsultaPendiente;
use App\Tarifas\ProveedorDeTarifas;
use App\Tarifas\TarifasConCircuitBreaker;
use App\Tarifas\TarifasConReintentos;
use App\Tarifas\TarifasHttp;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Tres capas, de afuera hacia adentro: el circuit breaker decide si vale la pena llamar,
        // los reintentos insisten, y TarifasHttp hace la llamada.
        $this->app->bind(ProveedorDeTarifas::class, fn () => new TarifasConCircuitBreaker(
            new TarifasConReintentos(new TarifasHttp),
        ));

        // El día 5 se cambia por el que pregunta a Contribuyentes por REST.
        $this->app->bind(ConsultaDeContribuyentes::class, ConsultaPendiente::class);
    }

    public function boot(): void
    {
        //
    }
}

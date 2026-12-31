<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('declaraciones', function (Blueprint $table) {
            $table->id();
            // Se arma con el id, por eso queda vacío un instante al crear.
            $table->string('numero', 20)->nullable()->unique();
            $table->string('estado', 20)->index();
            $table->string('nombre_declarante', 150);
            $table->string('correo_declarante');
            $table->string('producto', 150);
            $table->string('fabricante', 150);
            $table->decimal('grado_alcohol', 5, 2);
            $table->unsignedInteger('cantidad');
            $table->string('unidad', 20);
            $table->string('origen', 200);
            $table->string('destino', 200);
            $table->string('placa_vehiculo', 6);
            // En pesos, sin decimales. Vacío mientras sea borrador.
            $table->unsignedBigInteger('impuesto')->nullable();
            $table->timestamp('presentada_en')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('declaraciones');
    }
};

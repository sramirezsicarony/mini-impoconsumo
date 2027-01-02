<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tornaguias', function (Blueprint $table) {
            $table->id();
            $table->string('numero', 20)->nullable()->unique();
            $table->string('estado', 20)->index();

            // Copia de lo que traía el evento. Este servicio nunca le pregunta a Declaraciones.
            // "unique": aunque todo lo demás falle, la base no acepta dos tornaguías de la misma declaración.
            $table->string('numero_declaracion', 20)->unique();
            $table->unsignedBigInteger('contribuyente_id')->index();
            $table->string('nombre_declarante', 150);
            $table->string('correo_declarante');
            $table->string('producto', 150);
            $table->string('fabricante', 150);
            $table->decimal('grado_alcohol', 5, 2);
            $table->unsignedInteger('cantidad');
            $table->string('unidad', 20);
            $table->string('origen', 200);
            $table->string('destino', 200);
            $table->string('placa_vehiculo', 10);
            $table->unsignedBigInteger('impuesto');

            // Respuesta de Hacienda.
            $table->string('radicado_hacienda', 50)->nullable();
            $table->string('motivo')->nullable();
            $table->timestamp('respondida_en')->nullable();

            // Para seguir el trámite en los logs.
            $table->string('solicitud_id', 100)->nullable();
            $table->timestamps();
        });

        // Los avisos que ya se atendieron. Sirve para reconocer los repetidos.
        Schema::create('eventos_procesados', function (Blueprint $table) {
            $table->uuid('evento_id')->primary();
            $table->timestamp('procesado_en');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('eventos_procesados');
        Schema::dropIfExists('tornaguias');
    }
};

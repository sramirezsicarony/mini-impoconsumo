<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('outbox', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('tipo', 60);
            $table->json('datos');
            $table->string('solicitud_id', 100)->nullable();
            // Vacío mientras el aviso no haya salido hacia RabbitMQ.
            $table->timestamp('publicado_en')->nullable()->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('outbox');
    }
};

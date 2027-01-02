<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('declaraciones', function (Blueprint $table) {
            // La solicitud en que se presentó. Permite seguir el trámite aunque el impuesto se calcule después.
            $table->string('solicitud_id', 100)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('declaraciones', function (Blueprint $table) {
            $table->dropColumn('solicitud_id');
        });
    }
};

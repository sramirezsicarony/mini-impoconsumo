<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('declaraciones', function (Blueprint $table) {
            // Sale del token, nunca del formulario. Vacío solo en las creadas antes de este cambio.
            $table->unsignedBigInteger('contribuyente_id')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::table('declaraciones', function (Blueprint $table) {
            $table->dropIndex(['contribuyente_id']);
            $table->dropColumn('contribuyente_id');
        });
    }
};

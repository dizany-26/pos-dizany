<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('configuracion_catalogo', function (Blueprint $table) {
            $table->json('carrusel')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('configuracion_catalogo', fn (Blueprint $table) => $table->dropColumn('carrusel'));
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('marcas', 'descripcion')) {
            Schema::table('marcas', function (Blueprint $table) {
                $table->dropColumn('descripcion');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasColumn('marcas', 'descripcion')) {
            Schema::table('marcas', function (Blueprint $table) {
                $table->string('descripcion', 255)->nullable();
            });
        }
    }
};

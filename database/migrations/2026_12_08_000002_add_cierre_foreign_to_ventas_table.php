<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // La columna cierre_caja_id ya existe desde el Sprint 3; ahora que existe cierres_caja se agrega la FK
        Schema::table('ventas', function (Blueprint $table) {
            $table->foreign('cierre_caja_id')
                ->references('id')
                ->on('cierres_caja')
                ->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('ventas', function (Blueprint $table) {
            $table->dropForeign(['cierre_caja_id']);
        });
    }
};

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
        // La columna venta_id ya existe desde el Sprint 2; ahora que existe ventas se agrega la FK
        Schema::table('movimientos', function (Blueprint $table) {
            $table->foreign('venta_id')
                ->references('id')
                ->on('ventas')
                ->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('movimientos', function (Blueprint $table) {
            $table->dropForeign(['venta_id']);
        });
    }
};

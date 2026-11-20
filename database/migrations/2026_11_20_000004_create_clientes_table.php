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
        // Clientes (RF-008)
        Schema::create('clientes', function (Blueprint $table) {
            $table->id();

            // Se guarda sin puntos y con guion: 12345678-9
            $table->string('rut', 12)->unique();
            $table->string('nombre', 150);
            $table->string('telefono', 20)->nullable();
            $table->string('email', 100)->nullable();

            // 1 = activo, 0 = inactivo (no se puede elegir en nuevas ventas)
            $table->boolean('estado')->default(true);

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('clientes');
    }
};

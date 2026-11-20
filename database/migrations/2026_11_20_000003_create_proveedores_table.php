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
        // Proveedores: laboratorios y droguerias (RF-008)
        Schema::create('proveedores', function (Blueprint $table) {
            $table->id();

            // Se guarda sin puntos y con guion: 12345678-9
            $table->string('rut', 12)->unique();
            $table->string('razon_social', 150);

            // laboratorio o drogueria
            $table->string('tipo', 20)->default('drogueria');

            $table->string('contacto', 100)->nullable();
            $table->string('telefono', 20)->nullable();
            $table->string('email', 100)->nullable();
            $table->string('direccion', 255)->nullable();

            // 1 = activo, 0 = inactivo (no se puede elegir en nuevas compras)
            $table->boolean('estado')->default(true);

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('proveedores');
    }
};

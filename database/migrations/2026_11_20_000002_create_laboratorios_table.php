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
        // Laboratorios fabricantes (RF-005)
        Schema::create('laboratorios', function (Blueprint $table) {
            $table->id();

            $table->string('nombre', 100)->unique();

            // 1 = activo, 0 = inactivo (no se ofrece en el formulario de medicamentos)
            $table->boolean('estado')->default(true);

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('laboratorios');
    }
};

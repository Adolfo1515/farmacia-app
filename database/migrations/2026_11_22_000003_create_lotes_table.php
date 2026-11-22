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
        // Lotes con vencimiento. El stock de cada medicamento se calcula desde aqui
        Schema::create('lotes', function (Blueprint $table) {
            $table->id();

            $table->foreignId('producto_id')
                ->constrained('productos')
                ->restrictOnDelete();

            // Null solo si se carga stock inicial sin compra
            $table->foreignId('compra_id')
                ->nullable()
                ->constrained('compras')
                ->restrictOnDelete();

            $table->string('numero_lote', 50);
            $table->date('fecha_vencimiento');
            $table->integer('cantidad_inicial');
            $table->integer('stock_actual')->default(0);
            $table->decimal('costo_unitario', 12, 2);

            // activo, agotado, vencido o cuarentena
            $table->string('estado', 20)->default('activo');

            $table->timestamps();

            // No unico: el mismo lote puede llegar en dos compras
            $table->index(['producto_id', 'numero_lote']);
            $table->index('fecha_vencimiento');
            $table->index('estado');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lotes');
    }
};

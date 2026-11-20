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
        // Catalogo maestro de medicamentos (RF-006, RF-007, RF-012)
        Schema::create('productos', function (Blueprint $table) {
            $table->id();

            $table->foreignId('categoria_id')
                ->constrained('categorias')
                ->restrictOnDelete();

            $table->foreignId('laboratorio_id')
                ->constrained('laboratorios')
                ->restrictOnDelete();

            // SKU interno y codigo de barras EAN-13
            $table->string('codigo', 30)->unique();
            $table->string('codigo_barra', 13)->unique();

            // Nombre comercial y principio activo (DCI) para bioequivalentes
            $table->string('nombre', 150);
            $table->string('principio_activo', 150)->index();
            $table->string('concentracion', 50)->nullable();
            $table->string('forma_farmaceutica', 50)->nullable();

            // directa, receta o receta_retenida
            $table->string('condicion_venta', 20)->default('directa');

            $table->decimal('costo_neto', 12, 2)->default(0);
            $table->decimal('precio_venta', 12, 2);
            $table->integer('stock_minimo')->default(0);

            // 1 = activo, 0 = inactivo. No hay columna de stock: se calcula desde lotes
            $table->boolean('estado')->default(true);

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('productos');
    }
};

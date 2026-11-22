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
        // Orden de compra y su recepcion en la misma fila (RF-009)
        Schema::create('compras', function (Blueprint $table) {
            $table->id();

            $table->foreignId('proveedor_id')
                ->constrained('proveedores')
                ->restrictOnDelete();

            // Quien crea la orden
            $table->foreignId('user_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->date('fecha');
            $table->decimal('total', 12, 2)->default(0);

            // pendiente, recibida o anulada
            $table->string('estado', 20)->default('pendiente');

            // Se llenan al recepcionar: factura o guia y su folio
            $table->string('tipo_documento', 20)->nullable();
            $table->string('numero_documento', 30)->nullable();
            $table->date('fecha_recepcion')->nullable();

            $table->text('observacion')->nullable();

            $table->timestamps();

            $table->index('estado');
            $table->index('fecha');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('compras');
    }
};

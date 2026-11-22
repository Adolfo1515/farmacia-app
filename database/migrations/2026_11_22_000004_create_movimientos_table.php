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
        // Kardex: cada entrada o salida de un lote. No se edita ni se elimina
        Schema::create('movimientos', function (Blueprint $table) {
            $table->id();

            $table->foreignId('producto_id')
                ->constrained('productos')
                ->restrictOnDelete();

            $table->foreignId('lote_id')
                ->constrained('lotes')
                ->restrictOnDelete();

            $table->foreignId('user_id')
                ->constrained('users')
                ->restrictOnDelete();

            // entrada_compra, salida_venta, entrada_anulacion, merma_..., ajuste_...
            $table->string('tipo', 30);

            // Siempre positiva; el tipo dice si suma o resta. Saldo = stock del lote despues del movimiento
            $table->integer('cantidad');
            $table->integer('saldo');

            $table->foreignId('compra_id')
                ->nullable()
                ->constrained('compras')
                ->restrictOnDelete();

            // La FK se agrega en el Sprint 3, cuando exista la tabla ventas
            $table->unsignedBigInteger('venta_id')->nullable()->index();

            $table->string('observacion', 255)->nullable();

            $table->timestamp('created_at')->nullable();

            $table->index(['producto_id', 'created_at']);
            $table->index('tipo');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('movimientos');
    }
};

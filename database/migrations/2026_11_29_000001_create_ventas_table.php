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
        // Venta del punto de venta (RF-016, RF-017). Los precios llevan IVA incluido
        Schema::create('ventas', function (Blueprint $table) {
            $table->id();

            // Correlativo que se calcula dentro de la transaccion de la venta
            $table->unsignedInteger('folio')->unique();

            // Vendedor
            $table->foreignId('user_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->foreignId('cliente_id')
                ->nullable()
                ->constrained('clientes')
                ->restrictOnDelete();

            // La FK se agrega en el Sprint 4, cuando exista la tabla cierres_caja
            $table->unsignedBigInteger('cierre_caja_id')->nullable()->index();

            $table->dateTime('fecha');
            $table->decimal('neto', 12, 2);
            $table->decimal('iva', 12, 2);
            $table->decimal('total', 12, 2);

            // efectivo, debito, credito o transferencia
            $table->string('medio_pago', 20);

            // Solo en efectivo
            $table->decimal('monto_recibido', 12, 2)->nullable();
            $table->decimal('vuelto', 12, 2)->default(0);

            // pagada o anulada
            $table->string('estado', 20)->default('pagada');
            $table->string('motivo_anulacion', 255)->nullable();

            $table->timestamps();

            $table->index('fecha');
            $table->index('estado');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ventas');
    }
};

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
        // Arqueo y cierre de caja por vendedor (RF-022)
        Schema::create('cierres_caja', function (Blueprint $table) {
            $table->id();

            // Usuario que cierra sus ventas
            $table->foreignId('user_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->dateTime('fecha_cierre');
            $table->unsignedInteger('cantidad_ventas')->default(0);

            // Un total por cada medio de pago de Venta::MEDIOS_PAGO
            $table->decimal('total_efectivo', 12, 2)->default(0);
            $table->decimal('total_debito', 12, 2)->default(0);
            $table->decimal('total_credito', 12, 2)->default(0);
            $table->decimal('total_transferencia', 12, 2)->default(0);
            $table->decimal('total_general', 12, 2)->default(0);

            // Diferencia = efectivo contado - total en efectivo
            $table->decimal('efectivo_contado', 12, 2);
            $table->decimal('diferencia', 12, 2);
            $table->string('observacion', 255)->nullable();

            $table->timestamps();

            $table->index('fecha_cierre');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cierres_caja');
    }
};

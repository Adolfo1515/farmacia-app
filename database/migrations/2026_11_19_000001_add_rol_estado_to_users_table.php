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
        Schema::table('users', function (Blueprint $table) {
            // admin, vendedor o bodega
            $table->string('rol', 20)
                ->default('vendedor')
                ->after('password');

            // 1 = activo, 0 = inactivo (no puede iniciar sesion)
            $table->boolean('estado')
                ->default(true)
                ->after('rol');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'rol',
                'estado',
            ]);
        });
    }
};

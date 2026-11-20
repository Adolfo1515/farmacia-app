<?php

namespace Database\Seeders;

use App\Models\Cliente;
use Illuminate\Database\Seeder;

class ClienteSeeder extends Seeder
{
    /**
     * Clientes de ejemplo. Datos ficticios con RUT de digito verificador valido.
     */
    public function run(): void
    {
        $clientes = [
            [
                'rut' => '12345678-5',
                'nombre' => 'Juan Pérez González',
                'telefono' => '+56 9 8765 4321',
                'email' => 'juan.perez@correo.cl',
            ],
            [
                'rut' => '15678234-3',
                'nombre' => 'María Fernández Soto',
                'telefono' => '+56 9 7654 3210',
                'email' => 'maria.fernandez@correo.cl',
            ],
            [
                'rut' => '9876543-3',
                'nombre' => 'Luis Araya Muñoz',
                'telefono' => '+56 9 6543 2109',
                'email' => null,
            ],
            [
                'rut' => '18234567-9',
                'nombre' => 'Camila Torres Vega',
                'telefono' => null,
                'email' => 'camila.torres@correo.cl',
            ],
            [
                'rut' => '16543210-K',
                'nombre' => 'Pedro Castillo Reyes',
                'telefono' => '+56 9 5432 1098',
                'email' => null,
            ],
        ];

        foreach ($clientes as $cliente) {
            Cliente::create([
                'rut' => $cliente['rut'],
                'nombre' => $cliente['nombre'],
                'telefono' => $cliente['telefono'],
                'email' => $cliente['email'],
                'estado' => true,
            ]);
        }
    }
}

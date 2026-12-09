<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Un usuario por rol. Clave inicial: 12345678
        $usuarios = [
            [
                'name' => 'Administrador',
                'email' => 'admin@lastorres.cl',
                'rol' => 'admin',
            ],
            [
                'name' => 'Vendedor',
                'email' => 'vendedor@lastorres.cl',
                'rol' => 'vendedor',
            ],
            [
                'name' => 'Bodeguero',
                'email' => 'bodega@lastorres.cl',
                'rol' => 'bodega',
            ],
        ];

        foreach ($usuarios as $usuario) {
            User::create([
                'name' => $usuario['name'],
                'email' => $usuario['email'],
                'password' => '12345678',
                'rol' => $usuario['rol'],
                'estado' => true,
            ]);
        }

        // Catalogos de ejemplo
        $this->call([
            CategoriaSeeder::class,
            LaboratorioSeeder::class,
            ProductoSeeder::class,
            ProveedorSeeder::class,
            ClienteSeeder::class,
        ]);

        // Compras, ventas, mermas y cierres de caja de demostracion
        $this->call(DemoSeeder::class);
    }
}

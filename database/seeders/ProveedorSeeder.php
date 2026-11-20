<?php

namespace Database\Seeders;

use App\Models\Proveedor;
use Illuminate\Database\Seeder;

class ProveedorSeeder extends Seeder
{
    /**
     * Proveedores de ejemplo. Datos ficticios con RUT de digito verificador valido.
     */
    public function run(): void
    {
        $proveedores = [
            [
                'rut' => '76123456-0',
                'razon_social' => 'Droguería Central Ltda.',
                'tipo' => 'drogueria',
                'contacto' => 'Marcela Rojas',
                'telefono' => '+56 2 2345 6789',
                'email' => 'ventas@drogueriacentral.cl',
                'direccion' => 'Av. Matta 1250, Santiago',
            ],
            [
                'rut' => '76345678-1',
                'razon_social' => 'Distribuidora Farmacéutica del Sur SpA',
                'tipo' => 'drogueria',
                'contacto' => 'Jorge Muñoz',
                'telefono' => '+56 41 223 4455',
                'email' => 'pedidos@farmasur.cl',
                'direccion' => 'Calle Colo Colo 456, Concepción',
            ],
            [
                'rut' => '77234567-4',
                'razon_social' => 'Comercial Salud Norte Ltda.',
                'tipo' => 'drogueria',
                'contacto' => 'Paula Contreras',
                'telefono' => '+56 55 245 6677',
                'email' => 'contacto@saludnorte.cl',
                'direccion' => 'Av. Grecia 890, Antofagasta',
            ],
            [
                'rut' => '96512345-8',
                'razon_social' => 'Laboratorios Andinos S.A.',
                'tipo' => 'laboratorio',
                'contacto' => 'Ricardo Soto',
                'telefono' => '+56 2 2456 7788',
                'email' => 'ventas@labandinos.cl',
                'direccion' => 'Av. Quilín 3450, Macul',
            ],
            [
                'rut' => '76987654-5',
                'razon_social' => 'Laboratorio Genéricos Chile SpA',
                'tipo' => 'laboratorio',
                'contacto' => 'Carolina Díaz',
                'telefono' => '+56 2 2567 8899',
                'email' => 'comercial@genericoschile.cl',
                'direccion' => 'Camino Lo Boza 120, Pudahuel',
            ],
        ];

        foreach ($proveedores as $proveedor) {
            Proveedor::create([
                'rut' => $proveedor['rut'],
                'razon_social' => $proveedor['razon_social'],
                'tipo' => $proveedor['tipo'],
                'contacto' => $proveedor['contacto'],
                'telefono' => $proveedor['telefono'],
                'email' => $proveedor['email'],
                'direccion' => $proveedor['direccion'],
                'estado' => true,
            ]);
        }
    }
}

<?php

namespace Database\Seeders;

use App\Models\Compra;
use App\Models\CompraDetalle;
use App\Models\Producto;
use App\Models\Proveedor;
use App\Models\User;
use App\Support\Inventario;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CompraSeeder extends Seeder
{
    /**
     * Ordenes de compra de ejemplo: recibidas (con lotes y movimientos), pendientes y una anulada.
     * Los vencimientos se calculan desde hoy para tener lotes de los 4 colores del semaforo.
     */
    public function run(): void
    {
        $bodeguero = User::where('rol', 'bodega')->first();

        // proveedor, estado, dias atras, documento, folio, lineas [sku, cantidad, costo, lote, dias para vencer]
        $compras = [
            [
                '76123456-0', 'recibida', 20, 'factura', '104523', [
                    ['MED-0001', 100, 450, 'PC2401A', 400],
                    ['MED-0002', 60, 380, 'MP2311', 75],
                    ['MED-0005', 80, 600, 'IB2405', 300],
                    ['MED-0008', 30, 1500, 'AM2402', 45],
                    ['MED-0011', 50, 800, 'LS2403', 200],
                    ['MED-0016', 40, 550, 'OM2312', 20],
                ],
            ],
            [
                '76987654-5', 'recibida', 10, 'guia', '8841', [
                    ['MED-0003', 25, 900, 'SV1G2404', 250],
                    ['MED-0006', 10, 950, 'AN6002', 85],
                    ['MED-0013', 12, 500, 'EN1003', 55],
                    ['MED-0015', 30, 400, 'LO2405', 15],
                    ['MED-0019', 8, 1400, 'PCC2401', 180],
                ],
            ],
            [
                '76345678-1', 'pendiente', 2, null, null, [
                    ['MED-0009', 40, 1700],
                    ['MED-0010', 20, 2500],
                    ['MED-0014', 30, 700],
                ],
            ],
            [
                '77234567-4', 'pendiente', 1, null, null, [
                    ['MED-0004', 15, 1200],
                    ['MED-0017', 10, 2000],
                ],
            ],
            [
                '96512345-8', 'anulada', 15, null, null, [
                    ['MED-0007', 20, 1800],
                ],
            ],
        ];

        foreach ($compras as $datos) {
            DB::transaction(function () use ($datos, $bodeguero) {
                $compra = Compra::create([
                    'proveedor_id' => Proveedor::where('rut', $datos[0])->value('id'),
                    'user_id' => $bodeguero->id,
                    'fecha' => now()->subDays($datos[2])->toDateString(),
                    'estado' => Compra::ESTADO_PENDIENTE,
                ]);

                $total = 0;

                foreach ($datos[5] as $linea) {
                    CompraDetalle::create([
                        'compra_id' => $compra->id,
                        'producto_id' => Producto::where('codigo', $linea[0])->value('id'),
                        'cantidad' => $linea[1],
                        'costo_unitario' => $linea[2],
                        'subtotal' => $linea[1] * $linea[2],
                    ]);

                    $total += $linea[1] * $linea[2];
                }

                $compra->total = $total;
                $compra->estado = $datos[1];

                // Las recibidas pasan por Inventario igual que en la pantalla de recepcion
                if ($datos[1] == Compra::ESTADO_RECIBIDA) {
                    $compra->tipo_documento = $datos[3];
                    $compra->numero_documento = $datos[4];
                    $compra->fecha_recepcion = now()->subDays($datos[2] - 2)->toDateString();

                    foreach ($datos[5] as $linea) {
                        Inventario::entradaCompra(
                            $compra,
                            Producto::where('codigo', $linea[0])->value('id'),
                            $linea[3],
                            now()->addDays($linea[4])->toDateString(),
                            $linea[1],
                            $linea[2]
                        );
                    }
                }

                $compra->save();
            });
        }
    }
}

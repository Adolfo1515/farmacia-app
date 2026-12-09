<?php

namespace Database\Seeders;

use App\Models\Categoria;
use App\Models\Laboratorio;
use App\Models\Producto;
use Illuminate\Database\Seeder;

class ProductoSeeder extends Seeder
{
    /**
     * Medicamentos de ejemplo. Varios comparten principio activo para probar los bioequivalentes.
     * El nombre comercial siempre lleva la concentracion.
     */
    public function run(): void
    {
        // codigo, codigo_barra, nombre, principio_activo, concentracion, forma, familia, laboratorio, condicion, costo, precio, minimo
        $productos = [
            ['MED-0001', '7800000010015', 'Paracetamol 500 mg', 'Paracetamol', '500 mg', 'Comprimido', 'Analgésicos', 'Laboratorio Chile', 'directa', 450, 990, 20],
            ['MED-0002', '7800000010022', 'Paracetamol 500 mg', 'Paracetamol', '500 mg', 'Comprimido', 'Analgésicos', 'Mintlab', 'directa', 380, 850, 20],
            ['MED-0003', '7800000010039', 'Paracetamol 1 g', 'Paracetamol', '1 g', 'Comprimido', 'Analgésicos', 'Saval', 'directa', 900, 1890, 10],
            ['MED-0004', '7800000010046', 'Paracetamol Infantil 160 mg/5 ml', 'Paracetamol', '160 mg/5 ml', 'Jarabe', 'Analgésicos', 'Pasteur', 'directa', 1200, 2490, 5],
            ['MED-0005', '7800000010053', 'Ibuprofeno 400 mg', 'Ibuprofeno', '400 mg', 'Comprimido recubierto', 'Antiinflamatorios', 'Laboratorio Chile', 'directa', 600, 1290, 20],
            ['MED-0006', '7800000010060', 'Ibuprofeno 600 mg', 'Ibuprofeno', '600 mg', 'Comprimido recubierto', 'Antiinflamatorios', 'Andrómaco', 'directa', 950, 1990, 15],
            ['MED-0007', '7800000010077', 'Ketoprofeno 50 mg', 'Ketoprofeno', '50 mg', 'Cápsula', 'Antiinflamatorios', 'Saval', 'receta', 1800, 3990, 10],
            ['MED-0008', '7800000010084', 'Amoxicilina 500 mg', 'Amoxicilina', '500 mg', 'Cápsula', 'Antibióticos', 'Laboratorio Chile', 'receta', 1500, 3290, 10],
            ['MED-0009', '7800000010091', 'Amoxicilina 500 mg', 'Amoxicilina', '500 mg', 'Cápsula', 'Antibióticos', 'Recalcine', 'receta', 1700, 3690, 10],
            ['MED-0010', '7800000010107', 'Azitromicina 500 mg', 'Azitromicina', '500 mg', 'Comprimido recubierto', 'Antibióticos', 'Bagó', 'receta', 2500, 5490, 5],
            ['MED-0011', '7800000010114', 'Losartán 50 mg', 'Losartán', '50 mg', 'Comprimido recubierto', 'Antihipertensivos', 'Laboratorio Chile', 'receta', 800, 1990, 15],
            ['MED-0012', '7800000010121', 'Losartán 50 mg', 'Losartán', '50 mg', 'Comprimido recubierto', 'Antihipertensivos', 'Saval', 'receta', 1100, 2590, 15],
            ['MED-0013', '7800000010138', 'Enalapril 10 mg', 'Enalapril', '10 mg', 'Comprimido', 'Antihipertensivos', 'Mintlab', 'receta', 500, 1190, 15],
            ['MED-0014', '7800000010145', 'Metformina 850 mg', 'Metformina', '850 mg', 'Comprimido recubierto', 'Antidiabéticos', 'Andrómaco', 'receta', 700, 1690, 15],
            ['MED-0015', '7800000010152', 'Loratadina 10 mg', 'Loratadina', '10 mg', 'Comprimido', 'Antihistamínicos', 'Mintlab', 'directa', 400, 990, 10],
            ['MED-0016', '7800000010169', 'Omeprazol 20 mg', 'Omeprazol', '20 mg', 'Cápsula', 'Antiácidos y digestivos', 'Laboratorio Chile', 'directa', 550, 1290, 15],
            ['MED-0017', '7800000010176', 'Vitamina C 1 g', 'Ácido ascórbico', '1 g', 'Comprimido', 'Vitaminas y suplementos', 'Bayer', 'directa', 2000, 4290, 5],
            ['MED-0018', '7800000010183', 'Clotrimazol 1%', 'Clotrimazol', '1%', 'Crema', 'Dermatológicos', 'Pasteur', 'directa', 1300, 2790, 5],
            ['MED-0019', '7800000010190', 'Paracetamol con Codeína 500 mg/30 mg', 'Paracetamol + Codeína', '500 mg/30 mg', 'Comprimido', 'Analgésicos', 'Saval', 'receta_retenida', 1400, 3190, 5],
            ['MED-0020', '7800000010206', 'Tramadol 50 mg', 'Tramadol', '50 mg', 'Cápsula', 'Analgésicos', 'Andrómaco', 'receta_retenida', 2200, 4890, 5],
        ];

        foreach ($productos as $producto) {
            Producto::create([
                'codigo' => $producto[0],
                'codigo_barra' => $producto[1],
                'nombre' => $producto[2],
                'principio_activo' => $producto[3],
                'concentracion' => $producto[4],
                'forma_farmaceutica' => $producto[5],
                'categoria_id' => Categoria::where('nombre', $producto[6])->value('id'),
                'laboratorio_id' => Laboratorio::where('nombre', $producto[7])->value('id'),
                'condicion_venta' => $producto[8],
                'costo_neto' => $producto[9],
                'precio_venta' => $producto[10],
                'stock_minimo' => $producto[11],
                'estado' => true,
            ]);
        }
    }
}

<?php

namespace Database\Seeders;

use App\Models\Laboratorio;
use Illuminate\Database\Seeder;

class LaboratorioSeeder extends Seeder
{
    /**
     * Laboratorios fabricantes de ejemplo.
     */
    public function run(): void
    {
        $laboratorios = [
            'Laboratorio Chile',
            'Saval',
            'Andrómaco',
            'Recalcine',
            'Bagó',
            'Mintlab',
            'Pasteur',
            'Bayer',
        ];

        foreach ($laboratorios as $nombre) {
            Laboratorio::create([
                'nombre' => $nombre,
                'estado' => true,
            ]);
        }
    }
}

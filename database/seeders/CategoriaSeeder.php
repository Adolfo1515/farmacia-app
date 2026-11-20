<?php

namespace Database\Seeders;

use App\Models\Categoria;
use Illuminate\Database\Seeder;

class CategoriaSeeder extends Seeder
{
    /**
     * Familias terapeuticas de ejemplo.
     */
    public function run(): void
    {
        $categorias = [
            'Analgésicos' => 'Alivio del dolor y la fiebre',
            'Antiinflamatorios' => 'AINE y corticoides de uso oral',
            'Antibióticos' => 'Tratamiento de infecciones bacterianas',
            'Antihipertensivos' => 'Control de la presión arterial',
            'Antidiabéticos' => 'Control de la glicemia',
            'Antihistamínicos' => 'Alergias y rinitis',
            'Antiácidos y digestivos' => 'Acidez, gastritis y malestar digestivo',
            'Vitaminas y suplementos' => 'Vitaminas, minerales y suplementos',
            'Antigripales' => 'Síntomas del resfrío y la gripe',
            'Dermatológicos' => 'Cremas y tratamientos de la piel',
        ];

        foreach ($categorias as $nombre => $descripcion) {
            Categoria::create([
                'nombre' => $nombre,
                'descripcion' => $descripcion,
                'estado' => true,
            ]);
        }
    }
}

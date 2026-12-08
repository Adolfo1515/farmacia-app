<?php

namespace App\Exports;

use App\Models\Lote;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Hoja Excel de un reporte (RF-023). Recibe las mismas tablas que se ven en pantalla.
 * Arriba van el titulo, los filtros y la fecha de emision; luego cada tabla con su encabezado
 * en negrita, sus filas y su total. Los montos quedan como numeros con separador de miles.
 * Con WithStrictNullComparison los ceros se escriben y solo las celdas null quedan vacias.
 */
class ReporteExport implements FromArray, WithStyles, WithColumnWidths, WithTitle, WithStrictNullComparison
{
    private $titulo;
    private $filas = [];
    private $filasNegrita = [];
    private $celdasMonto = [];
    private $anchos = [];

    public function __construct($titulo, $textoFiltros, $tablas)
    {
        $this->titulo = $titulo;

        $this->agregar([config('farmacia.nombre') . ' - ' . $titulo], true);
        $this->agregar([$textoFiltros]);
        $this->agregar(['Emitido el ' . now()->format('d-m-Y H:i')]);

        foreach ($tablas as $tabla) {
            // Fila separadora. Lleva texto vacio para que la hoja no la omita
            $this->agregar(['']);

            if ($tabla['titulo']) {
                $this->agregar([$tabla['titulo']], true);
            }

            $tipos = array_values($tabla['columnas']);

            $this->agregar(array_keys($tabla['columnas']), true, $tipos);

            if (empty($tabla['filas'])) {
                $this->agregar(['No hay datos para los filtros seleccionados.']);
                continue;
            }

            foreach ($tabla['filas'] as $fila) {
                $this->agregar($this->valores($fila, $tipos), false, $tipos);
            }

            if ($tabla['total']) {
                $this->agregar($tabla['total'], true, $tipos);
            }
        }
    }

    public function array(): array
    {
        return $this->filas;
    }

    public function title(): string
    {
        // Excel acepta hasta 31 caracteres en el nombre de la hoja
        return mb_substr($this->titulo, 0, 31);
    }

    public function styles(Worksheet $sheet)
    {
        foreach ($this->filasNegrita as $numero) {
            $sheet->getStyle($numero . ':' . $numero)->getFont()->setBold(true);
        }

        foreach ($this->celdasMonto as $celda) {
            $sheet->getStyle($celda)->getNumberFormat()->setFormatCode('#,##0');
        }
    }

    public function columnWidths(): array
    {
        return $this->anchos;
    }

    /**
     * Agrega una fila a la hoja. Si se indican los tipos, guarda que celdas son montos
     * y calcula el ancho de cada columna (las filas de titulo no cuentan para el ancho).
     */
    private function agregar($fila, $negrita = false, $tipos = null)
    {
        $this->filas[] = $fila;
        $numero = count($this->filas);

        if ($negrita) {
            $this->filasNegrita[] = $numero;
        }

        if (!$tipos) {
            return;
        }

        foreach (array_values($fila) as $i => $valor) {
            $letra = Coordinate::stringFromColumnIndex($i + 1);

            if ($tipos[$i] == 'monto' && is_numeric($valor)) {
                $this->celdasMonto[] = $letra . $numero;
            }

            $largo = mb_strlen((string) $valor) + 3;
            $this->anchos[$letra] = min(50, max($this->anchos[$letra] ?? 10, $largo));
        }
    }

    // El semaforo se escribe con su nombre
    private function valores($fila, $tipos)
    {
        foreach ($tipos as $i => $tipo) {
            if ($tipo == 'semaforo') {
                $fila[$i] = Lote::SEMAFORO[$fila[$i]]['nombre'] ?? $fila[$i];
            }
        }

        return $fila;
    }
}

<?php

namespace App\Http\Controllers;

use App\Exports\ReporteExport;
use App\Models\Compra;
use App\Models\Lote;
use App\Models\Movimiento;
use App\Models\Producto;
use App\Models\Proveedor;
use App\Models\User;
use App\Models\Venta;
use App\Models\VentaDetalle;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Facades\Excel;

class ReporteController extends Controller
{
    /**
     * Reportes de gestion (RF-023). Cada reporte indica que roles lo ven y que filtros usa.
     */
    const REPORTES = [
        'ventas' => [
            'titulo' => 'Ventas por período y vendedor',
            'descripcion' => 'Ventas pagadas del período, con totales por medio de pago y por vendedor.',
            'roles' => ['admin'],
            'filtros' => ['fechas', 'vendedor'],
        ],
        'mas-vendidos' => [
            'titulo' => 'Medicamentos más vendidos',
            'descripcion' => 'Unidades y monto vendido por medicamento en el período, sin ventas anuladas.',
            'roles' => ['admin'],
            'filtros' => ['fechas'],
        ],
        'compras' => [
            'titulo' => 'Compras por proveedor',
            'descripcion' => 'Órdenes de compra recibidas en el período y total por proveedor.',
            'roles' => ['admin', 'bodega'],
            'filtros' => ['fechas'],
        ],
        'inventario' => [
            'titulo' => 'Inventario valorizado',
            'descripcion' => 'Stock de los lotes activos y sin vencer por su costo, a la fecha.',
            'roles' => ['admin', 'bodega'],
            'filtros' => [],
        ],
        'vencimientos' => [
            'titulo' => 'Lotes próximos a vencer',
            'descripcion' => 'Lotes activos y en cuarentena que vencen dentro de los días indicados, con su semáforo.',
            'roles' => ['admin', 'bodega'],
            'filtros' => ['dias'],
        ],
        'mermas' => [
            'titulo' => 'Mermas',
            'descripcion' => 'Mermas por rotura y por vencimiento del período, con cantidad y costo.',
            'roles' => ['admin', 'bodega'],
            'filtros' => ['fechas'],
        ],
        'stock-critico' => [
            'titulo' => 'Stock crítico',
            'descripcion' => 'Medicamentos con stock disponible igual o bajo su mínimo, con unidades en cuarentena y vencidas.',
            'roles' => ['admin', 'bodega'],
            'filtros' => [],
        ],
    ];

    // Opciones del filtro de dias del reporte de vencimientos
    const DIAS = [30, 60, 90, 180];

    /**
     * Pantalla unica de reportes (RF-023): se elige el reporte y sus filtros, y con un solo clic
     * se ve en pantalla o se descarga en PDF o Excel con lo que esta seleccionado.
     */
    public function index(Request $request)
    {
        $reporte = $request->input('reporte');

        // Sin reporte elegido solo se muestra el formulario
        if (!array_key_exists($reporte, self::REPORTES)) {
            return $this->pantalla($request, null);
        }

        $this->verificarAcceso($reporte);

        if ($request->input('accion') == 'pdf') {
            return $this->pdf($request, $reporte);
        }

        if ($request->input('accion') == 'excel') {
            return $this->excel($request, $reporte);
        }

        return $this->pantalla($request, $reporte);
    }

    /**
     * Reporte en pantalla. Se mantiene la ruta reportes/{reporte} y muestra la misma pantalla unica.
     */
    public function show(Request $request, $reporte)
    {
        $this->verificarAcceso($reporte);

        return $this->pantalla($request, $reporte);
    }

    /**
     * Arma la pantalla de reportes con la lista segun el rol, los filtros y, si hay reporte elegido, sus tablas.
     */
    private function pantalla(Request $request, $reporte)
    {
        $reportes = array_filter(self::REPORTES, function ($item) {
            return in_array(Auth::user()->rol, $item['roles']);
        });

        $filtros = $this->filtros($request);
        $tablas = [];
        $config = null;
        $textoFiltros = '';

        if ($reporte) {
            $tablas = $this->tablas($reporte, $filtros);
            $config = self::REPORTES[$reporte];
            $textoFiltros = $this->textoFiltros($reporte, $filtros);
        }

        $semaforo = Lote::SEMAFORO;
        $dias = self::DIAS;

        $vendedores = User::whereIn('rol', [User::ROL_ADMIN, User::ROL_VENDEDOR])
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('reportes.index', compact(
            'reportes',
            'reporte',
            'config',
            'filtros',
            'tablas',
            'textoFiltros',
            'semaforo',
            'dias',
            'vendedores'
        ));
    }

    /**
     * Reporte en PDF con los datos de la farmacia, los filtros aplicados y la fecha de emision.
     */
    public function pdf(Request $request, $reporte)
    {
        $this->verificarAcceso($reporte);

        $filtros = $this->filtros($request);
        $tablas = $this->tablas($reporte, $filtros);
        $config = self::REPORTES[$reporte];
        $textoFiltros = $this->textoFiltros($reporte, $filtros);
        $semaforo = Lote::SEMAFORO;

        $pdf = Pdf::loadView('reportes.pdf', compact('config', 'tablas', 'textoFiltros', 'semaforo'))
            ->setPaper('letter', 'landscape');

        return $pdf->download($this->nombreArchivo($reporte) . '.pdf');
    }

    /**
     * Reporte en Excel, con encabezados en negrita y montos como numeros.
     */
    public function excel(Request $request, $reporte)
    {
        $this->verificarAcceso($reporte);

        $filtros = $this->filtros($request);
        $tablas = $this->tablas($reporte, $filtros);
        $config = self::REPORTES[$reporte];
        $textoFiltros = $this->textoFiltros($reporte, $filtros);

        $export = new ReporteExport($config['titulo'], $textoFiltros, $tablas);

        return Excel::download($export, $this->nombreArchivo($reporte) . '.xlsx');
    }

    /**
     * Filtros del reporte. Sin fechas se usa el mes actual hasta hoy.
     * "Hasta" no puede ser anterior a "desde".
     */
    private function filtros(Request $request)
    {
        $filtros = [
            'desde' => $request->input('desde') ?: now()->startOfMonth()->toDateString(),
            'hasta' => $request->input('hasta') ?: now()->toDateString(),
            'user_id' => $request->input('user_id'),
            'dias' => $request->input('dias') ?: 90,
        ];

        Validator::make($filtros, [
            'desde' => 'required|date',
            'hasta' => 'required|date|after_or_equal:desde',
            'user_id' => 'nullable|integer|exists:users,id',
            'dias' => 'required|in:' . implode(',', self::DIAS),
        ], [
            'hasta.after_or_equal' => 'La fecha hasta no puede ser anterior a la fecha desde.',
        ], [
            'desde' => 'desde',
            'hasta' => 'hasta',
            'user_id' => 'vendedor',
            'dias' => 'días',
        ])->validate();

        $filtros['dias'] = (int) $filtros['dias'];

        return $filtros;
    }

    /**
     * Arma las tablas del reporte. Cada tabla tiene titulo, columnas (nombre => tipo),
     * filas y una fila de total opcional. Los tipos son texto, numero, monto y semaforo.
     */
    private function tablas($reporte, $filtros)
    {
        switch ($reporte) {
            case 'ventas':
                return $this->reporteVentas($filtros);
            case 'mas-vendidos':
                return $this->reporteMasVendidos($filtros);
            case 'compras':
                return $this->reporteCompras($filtros);
            case 'inventario':
                return $this->reporteInventario();
            case 'vencimientos':
                return $this->reporteVencimientos($filtros);
            case 'mermas':
                return $this->reporteMermas($filtros);
            case 'stock-critico':
                return $this->reporteStockCritico();
        }

        abort(404);
    }

    /**
     * 1. Ventas pagadas del periodo, con totales por medio de pago y resumen por vendedor.
     */
    private function reporteVentas($filtros)
    {
        $ventas = Venta::with('user', 'cliente')
            ->where('estado', Venta::ESTADO_PAGADA)
            ->whereDate('fecha', '>=', $filtros['desde'])
            ->whereDate('fecha', '<=', $filtros['hasta'])
            ->when($filtros['user_id'], function ($query) use ($filtros) {
                $query->where('user_id', $filtros['user_id']);
            })
            ->orderBy('fecha')
            ->orderBy('folio')
            ->get();

        $filas = [];
        foreach ($ventas as $venta) {
            $filas[] = [
                $venta->folio,
                $venta->fecha->format('d-m-Y H:i'),
                $venta->user->name,
                $venta->cliente->nombre ?? 'Sin cliente',
                $venta->nombre_medio_pago,
                (int) $venta->total,
            ];
        }

        $listado = [
            'titulo' => 'Ventas',
            'columnas' => ['Folio' => 'numero', 'Fecha' => 'texto', 'Vendedor' => 'texto', 'Cliente' => 'texto', 'Medio de pago' => 'texto', 'Total' => 'monto'],
            'filas' => $filas,
            'total' => ['Total', null, null, null, null, (int) $ventas->sum('total')],
        ];

        // Totales por medio de pago
        $filas = [];
        foreach (Venta::MEDIOS_PAGO as $medio => $nombre) {
            $delMedio = $ventas->where('medio_pago', $medio);
            $filas[] = [$nombre, $delMedio->count(), (int) $delMedio->sum('total')];
        }

        $porMedio = [
            'titulo' => 'Totales por medio de pago',
            'columnas' => ['Medio de pago' => 'texto', 'Ventas' => 'numero', 'Total' => 'monto'],
            'filas' => $filas,
            'total' => ['Total general', $ventas->count(), (int) $ventas->sum('total')],
        ];

        // Resumen por vendedor, de mayor a menor total
        $filas = [];
        foreach ($ventas->groupBy('user_id') as $delVendedor) {
            $filas[] = [$delVendedor->first()->user->name, $delVendedor->count(), (int) $delVendedor->sum('total')];
        }

        usort($filas, function ($a, $b) {
            return $b[2] <=> $a[2];
        });

        $porVendedor = [
            'titulo' => 'Resumen por vendedor',
            'columnas' => ['Vendedor' => 'texto', 'Ventas' => 'numero', 'Total' => 'monto'],
            'filas' => $filas,
            'total' => ['Total general', $ventas->count(), (int) $ventas->sum('total')],
        ];

        return [$listado, $porMedio, $porVendedor];
    }

    /**
     * 2. Medicamentos mas vendidos del periodo. Solo ventas pagadas.
     */
    private function reporteMasVendidos($filtros)
    {
        $productos = VentaDetalle::join('ventas', 'ventas.id', '=', 'venta_detalles.venta_id')
            ->join('productos', 'productos.id', '=', 'venta_detalles.producto_id')
            ->where('ventas.estado', Venta::ESTADO_PAGADA)
            ->whereDate('ventas.fecha', '>=', $filtros['desde'])
            ->whereDate('ventas.fecha', '<=', $filtros['hasta'])
            ->groupBy('productos.id', 'productos.codigo', 'productos.nombre')
            ->selectRaw('productos.codigo, productos.nombre, SUM(venta_detalles.cantidad) as unidades, SUM(venta_detalles.subtotal) as monto')
            ->orderBy('unidades', 'desc')
            ->orderBy('productos.nombre')
            ->get();

        $filas = [];
        foreach ($productos as $i => $item) {
            $filas[] = [$i + 1, $item->codigo, $item->nombre, (int) $item->unidades, (int) $item->monto];
        }

        return [[
            'titulo' => null,
            'columnas' => ['N°' => 'numero', 'Código' => 'texto', 'Medicamento' => 'texto', 'Unidades' => 'numero', 'Monto' => 'monto'],
            'filas' => $filas,
            'total' => ['Total', null, null, (int) $productos->sum('unidades'), (int) $productos->sum('monto')],
        ]];
    }

    /**
     * 3. Ordenes de compra recibidas en el periodo y total por proveedor.
     */
    private function reporteCompras($filtros)
    {
        $compras = Compra::with('proveedor')
            ->where('estado', Compra::ESTADO_RECIBIDA)
            ->whereDate('fecha_recepcion', '>=', $filtros['desde'])
            ->whereDate('fecha_recepcion', '<=', $filtros['hasta'])
            ->orderBy('fecha_recepcion')
            ->orderBy('id')
            ->get();

        // Total por proveedor, ordenado por razon social
        $filas = [];
        foreach ($compras->groupBy('proveedor_id') as $delProveedor) {
            $proveedor = $delProveedor->first()->proveedor;
            $filas[] = [$proveedor->rut_formateado, $proveedor->razon_social, $delProveedor->count(), (int) $delProveedor->sum('total')];
        }

        usort($filas, function ($a, $b) {
            return strcmp($a[1], $b[1]);
        });

        $porProveedor = [
            'titulo' => 'Total por proveedor',
            'columnas' => ['RUT' => 'texto', 'Proveedor' => 'texto', 'Órdenes' => 'numero', 'Total' => 'monto'],
            'filas' => $filas,
            'total' => ['Total general', null, $compras->count(), (int) $compras->sum('total')],
        ];

        // Detalle de las ordenes recibidas
        $filas = [];
        foreach ($compras as $compra) {
            $filas[] = [
                $compra->numero,
                $compra->fecha_recepcion->format('d-m-Y'),
                $compra->proveedor->razon_social,
                trim($compra->nombre_documento . ' ' . $compra->numero_documento),
                (int) $compra->total,
            ];
        }

        $detalle = [
            'titulo' => 'Órdenes recibidas',
            'columnas' => ['Orden' => 'texto', 'Recepción' => 'texto', 'Proveedor' => 'texto', 'Documento' => 'texto', 'Total' => 'monto'],
            'filas' => $filas,
            'total' => ['Total', null, null, null, (int) $compras->sum('total')],
        ];

        return [$porProveedor, $detalle];
    }

    /**
     * 4. Inventario valorizado a la fecha: stock de lotes activos y sin vencer por su costo.
     */
    private function reporteInventario()
    {
        $lotes = Lote::with('producto')
            ->disponibles()
            ->where('stock_actual', '>', 0)
            ->get();

        $filas = [];
        $totalUnidades = 0;
        $totalValor = 0;

        foreach ($lotes->groupBy('producto_id') as $delProducto) {
            $producto = $delProducto->first()->producto;
            $unidades = (int) $delProducto->sum('stock_actual');
            $valor = 0;

            foreach ($delProducto as $lote) {
                $valor += $lote->stock_actual * $lote->costo_unitario;
            }

            $valor = (int) round($valor);
            $totalUnidades += $unidades;
            $totalValor += $valor;

            $filas[] = [$producto->codigo, $producto->nombre, $delProducto->count(), $unidades, $valor];
        }

        usort($filas, function ($a, $b) {
            return strcmp($a[1], $b[1]);
        });

        return [[
            'titulo' => null,
            'columnas' => ['Código' => 'texto', 'Medicamento' => 'texto', 'Lotes' => 'numero', 'Unidades' => 'numero', 'Valor' => 'monto'],
            'filas' => $filas,
            'total' => ['Total general', null, $lotes->count(), $totalUnidades, $totalValor],
        ]];
    }

    /**
     * 5. Lotes activos y en cuarentena con stock que vencen dentro de los dias indicados.
     */
    private function reporteVencimientos($filtros)
    {
        $lotes = Lote::with('producto')
            ->whereIn('estado', [Lote::ESTADO_ACTIVO, Lote::ESTADO_CUARENTENA])
            ->where('stock_actual', '>', 0)
            ->whereDate('fecha_vencimiento', '>', now()->toDateString())
            ->whereDate('fecha_vencimiento', '<=', now()->addDays($filtros['dias'])->toDateString())
            ->orderBy('fecha_vencimiento')
            ->orderBy('id')
            ->get();

        $filas = [];
        $totalValor = 0;

        foreach ($lotes as $lote) {
            $valor = (int) round($lote->stock_actual * $lote->costo_unitario);
            $totalValor += $valor;

            $filas[] = [
                $lote->producto->codigo,
                $lote->producto->nombre,
                $lote->numero_lote,
                $lote->fecha_vencimiento->format('d-m-Y'),
                $lote->dias_para_vencer,
                $lote->semaforo,
                $lote->nombre_estado,
                $lote->stock_actual,
                $valor,
            ];
        }

        return [[
            'titulo' => null,
            'columnas' => [
                'Código' => 'texto',
                'Medicamento' => 'texto',
                'Lote' => 'texto',
                'Vencimiento' => 'texto',
                'Días' => 'numero',
                'Semáforo' => 'semaforo',
                'Estado' => 'texto',
                'Stock' => 'numero',
                'Valor' => 'monto',
            ],
            'filas' => $filas,
            'total' => ['Total', null, null, null, null, null, null, (int) $lotes->sum('stock_actual'), $totalValor],
        ]];
    }

    /**
     * 6. Mermas por rotura y por vencimiento del periodo, con su costo segun el lote.
     */
    private function reporteMermas($filtros)
    {
        $tipos = [Movimiento::TIPO_MERMA_ROTURA, Movimiento::TIPO_MERMA_VENCIMIENTO];

        $movimientos = Movimiento::with('producto', 'lote', 'user')
            ->whereIn('tipo', $tipos)
            ->whereDate('created_at', '>=', $filtros['desde'])
            ->whereDate('created_at', '<=', $filtros['hasta'])
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        $filas = [];
        $costos = [];

        foreach ($movimientos as $movimiento) {
            $costo = (int) round($movimiento->cantidad * $movimiento->lote->costo_unitario);
            $costos[$movimiento->id] = $costo;

            $filas[] = [
                $movimiento->created_at->format('d-m-Y H:i'),
                $movimiento->nombre_tipo,
                $movimiento->producto->nombre,
                $movimiento->lote->numero_lote,
                $movimiento->cantidad,
                (int) $movimiento->lote->costo_unitario,
                $costo,
                $movimiento->user->name ?? '',
                $movimiento->observacion,
            ];
        }

        $listado = [
            'titulo' => 'Mermas',
            'columnas' => [
                'Fecha' => 'texto',
                'Tipo' => 'texto',
                'Medicamento' => 'texto',
                'Lote' => 'texto',
                'Cantidad' => 'numero',
                'Costo unitario' => 'monto',
                'Costo total' => 'monto',
                'Usuario' => 'texto',
                'Observación' => 'texto',
            ],
            'filas' => $filas,
            'total' => ['Total', null, null, null, (int) $movimientos->sum('cantidad'), null, array_sum($costos), null, null],
        ];

        // Totales por tipo de merma
        $filas = [];
        foreach ($tipos as $tipo) {
            $delTipo = $movimientos->where('tipo', $tipo);
            $costo = 0;

            foreach ($delTipo as $movimiento) {
                $costo += $costos[$movimiento->id];
            }

            $filas[] = [Movimiento::TIPOS[$tipo], $delTipo->count(), (int) $delTipo->sum('cantidad'), $costo];
        }

        $porTipo = [
            'titulo' => 'Totales por tipo',
            'columnas' => ['Tipo' => 'texto', 'Movimientos' => 'numero', 'Unidades' => 'numero', 'Costo' => 'monto'],
            'filas' => $filas,
            'total' => ['Total general', $movimientos->count(), (int) $movimientos->sum('cantidad'), array_sum($costos)],
        ];

        return [$listado, $porTipo];
    }

    /**
     * 7. Stock critico: mismo criterio del panel.
     */
    private function reporteStockCritico()
    {
        $filas = [];

        foreach (Producto::stockCritico() as $producto) {
            $filas[] = [
                $producto->codigo,
                $producto->nombre,
                $producto->laboratorio->nombre ?? '',
                (int) $producto->stock_minimo,
                $producto->stock_disponible,
                (int) $producto->stock_cuarentena,
                (int) $producto->stock_vencido,
            ];
        }

        return [[
            'titulo' => null,
            'columnas' => [
                'Código' => 'texto',
                'Medicamento' => 'texto',
                'Laboratorio' => 'texto',
                'Stock mínimo' => 'numero',
                'Disponible' => 'numero',
                'En cuarentena' => 'numero',
                'Vencido' => 'numero',
            ],
            'filas' => $filas,
            'total' => null,
        ]];
    }

    /**
     * Filtros aplicados en texto, para la pantalla, el PDF y el Excel.
     */
    private function textoFiltros($reporte, $filtros)
    {
        $usa = self::REPORTES[$reporte]['filtros'];
        $partes = [];

        if (in_array('fechas', $usa)) {
            $partes[] = 'Desde ' . date('d-m-Y', strtotime($filtros['desde'])) . ' hasta ' . date('d-m-Y', strtotime($filtros['hasta']));
        }

        if (in_array('vendedor', $usa)) {
            $vendedor = $filtros['user_id'] ? User::find($filtros['user_id']) : null;
            $partes[] = 'Vendedor: ' . ($vendedor ? $vendedor->name : 'Todos');
        }

        if (in_array('dias', $usa)) {
            $partes[] = 'Vencen dentro de ' . $filtros['dias'] . ' días (al ' . now()->format('d-m-Y') . ')';
        }

        if (empty($usa)) {
            $partes[] = 'Al ' . now()->format('d-m-Y');
        }

        return implode(' · ', $partes);
    }

    private function nombreArchivo($reporte)
    {
        return 'reporte-' . $reporte . '-' . now()->format('Y-m-d');
    }

    /**
     * Bodega no ve los reportes de ventas. El vendedor ya queda fuera por el middleware.
     */
    private function verificarAcceso($reporte)
    {
        if (!in_array(Auth::user()->rol, self::REPORTES[$reporte]['roles'])) {
            abort(403, 'No tiene permiso para ver este reporte.');
        }
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Bitacora;
use App\Models\Cliente;
use App\Models\Producto;
use App\Models\User;
use App\Models\Venta;
use App\Support\Inventario;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class VentaController extends Controller
{
    /**
     * Listado de ventas con filtros por fecha, vendedor y folio (RF-019).
     * El vendedor ve solo sus ventas; el administrador ve todas.
     */
    public function index(Request $request)
    {
        $desde = $request->input('desde');
        $hasta = $request->input('hasta');
        $folio = trim((string) $request->input('folio'));
        $userId = $request->input('user_id');
        $esAdmin = Auth::user()->esAdmin();

        // El vendedor no puede filtrar por otro vendedor
        if (!$esAdmin) {
            $userId = Auth::id();
        }

        $ventas = Venta::with('user', 'cliente')
            ->when($desde, function ($query) use ($desde) {
                $query->whereDate('fecha', '>=', $desde);
            })
            ->when($hasta, function ($query) use ($hasta) {
                $query->whereDate('fecha', '<=', $hasta);
            })
            ->when($folio, function ($query) use ($folio) {
                $query->where('folio', (int) preg_replace('/[^0-9]/', '', $folio));
            })
            ->when($userId, function ($query) use ($userId) {
                $query->where('user_id', $userId);
            })
            ->orderBy('folio', 'desc')
            ->paginate(15)
            ->withQueryString();

        // Para el filtro: usuarios que pueden vender
        $vendedores = User::whereIn('rol', [User::ROL_ADMIN, User::ROL_VENDEDOR])
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('ventas.index', compact('ventas', 'vendedores', 'desde', 'hasta', 'folio', 'userId', 'esAdmin'));
    }

    /**
     * Detalle de la venta con sus lotes.
     */
    public function show(Venta $venta)
    {
        $this->verificarAcceso($venta);

        $venta->load('user', 'cliente', 'detalles.producto', 'detalles.lote');

        return view('ventas.show', compact('venta'));
    }

    /**
     * Comprobante para impresora termica de 80 mm (RF-018). Se abre al confirmar la venta
     * y se puede reimprimir desde el listado.
     */
    public function comprobante(Venta $venta)
    {
        $this->verificarAcceso($venta);

        $venta->load('user', 'cliente', 'detalles.producto', 'detalles.lote');

        return view('ventas.comprobante', compact('venta'));
    }

    /**
     * Anula una venta (RF-019). Solo administrador y con motivo.
     * En una transaccion: devuelve las unidades a sus lotes, registra los movimientos y la bitacora.
     */
    public function anular(Request $request, Venta $venta)
    {
        $request->validate([
            'motivo' => 'required|string|max:255',
        ], [], [
            'motivo' => 'motivo',
        ]);

        $anulada = DB::transaction(function () use ($request, $venta) {
            // Se bloquea la venta para que no se anule dos veces al mismo tiempo
            $venta = Venta::lockForUpdate()->find($venta->id);

            if ($venta->estaAnulada()) {
                return false;
            }

            Inventario::entradaAnulacion($venta, Auth::id());

            $venta->estado = Venta::ESTADO_ANULADA;
            $venta->motivo_anulacion = trim($request->motivo);
            $venta->save();

            Bitacora::registrar('venta_anulada', 'Venta folio ' . $venta->folio . ' por $'
                . number_format($venta->total, 0, ',', '.') . '. Motivo: ' . $venta->motivo_anulacion);

            return true;
        });

        if (!$anulada) {
            return redirect()->route('ventas.show', $venta)
                ->with('error', 'La venta folio ' . $venta->folio . ' ya está anulada.');
        }

        return redirect()->route('ventas.show', $venta)
            ->with('success', 'Venta folio ' . $venta->folio . ' anulada. Las unidades volvieron a sus lotes.');
    }

    /**
     * Pantalla de venta (RF-013). El detalle se arma en pantalla con jQuery, sin recargar.
     */
    public function create()
    {
        $mediosPago = Venta::MEDIOS_PAGO;

        return view('ventas.create', compact('mediosPago'));
    }

    /**
     * Busca un medicamento por codigo de barras o SKU exacto (lector USB) y lo devuelve en JSON.
     */
    public function producto(Request $request)
    {
        $codigo = trim((string) $request->input('codigo'));

        if ($codigo == '') {
            return response()->json(['mensaje' => 'Ingrese un código de barras.'], 422);
        }

        $producto = Producto::activos()
            ->with(['laboratorio', 'lotes' => function ($q) {
                $q->fefo();
            }])
            ->conStock()
            ->where(function ($q) use ($codigo) {
                $q->where('codigo_barra', $codigo)
                    ->orWhere('codigo', strtoupper($codigo));
            })
            ->first();

        if (!$producto) {
            return response()->json(['mensaje' => 'No existe un medicamento activo con el código ' . $codigo . '.'], 404);
        }

        return response()->json($this->datosProducto($producto));
    }

    /**
     * Busqueda por nombre comercial o principio activo para el Select2 de la pantalla de venta.
     */
    public function productos(Request $request)
    {
        $buscar = trim((string) $request->input('q'));
        $resultados = [];

        if (mb_strlen($buscar) >= 2) {
            $productos = Producto::activos()
                ->with(['laboratorio', 'lotes' => function ($q) {
                    $q->fefo();
                }])
                ->conStock()
                ->where(function ($q) use ($buscar) {
                    $q->where('nombre', 'like', "%$buscar%")
                        ->orWhere('principio_activo', 'like', "%$buscar%");
                })
                ->orderBy('nombre')
                ->limit(20)
                ->get();

            foreach ($productos as $producto) {
                $datos = $this->datosProducto($producto);

                // El SKU y el laboratorio distinguen los bioequivalentes que tienen el mismo nombre
                $datos['text'] = $producto->codigo . ' · ' . $datos['nombre'] . ' · ' . $datos['laboratorio'];

                // Sin stock disponible se muestra deshabilitado en el buscador
                if ($datos['stock'] > 0) {
                    $datos['text'] .= ' · Stock ' . $datos['stock'] . ' · Vence ' . $datos['lotes'][0]['vencimiento'];
                } else {
                    $datos['text'] .= ' · Sin stock';
                    $datos['disabled'] = true;
                }

                $resultados[] = $datos;
            }
        }

        return response()->json(['results' => $resultados]);
    }

    /**
     * Busqueda de clientes activos por RUT o nombre para el Select2 de la pantalla de venta.
     */
    public function clientes(Request $request)
    {
        $buscar = trim((string) $request->input('q'));

        // El RUT se guarda sin puntos y con la K en mayuscula
        $buscarRut = strtoupper(str_replace('.', '', $buscar));

        $clientes = Cliente::activos()
            ->when($buscar, function ($query) use ($buscar, $buscarRut) {
                $query->where(function ($q) use ($buscar, $buscarRut) {
                    $q->where('nombre', 'like', "%$buscar%")
                        ->orWhere('rut', 'like', "%$buscarRut%");
                });
            })
            ->orderBy('nombre')
            ->limit(20)
            ->get(['id', 'rut', 'nombre']);

        $resultados = [];

        foreach ($clientes as $cliente) {
            $resultados[] = [
                'id' => $cliente->id,
                'text' => $cliente->rut_formateado . ' - ' . $cliente->nombre,
            ];
        }

        return response()->json(['results' => $resultados]);
    }

    /**
     * Registra la venta en una sola transaccion (RF-014, RF-016, RF-017). Responde en JSON.
     */
    public function store(Request $request)
    {
        $request->validate([
            'cliente_id' => 'nullable|integer|exists:clientes,id,estado,1',
            'detalle' => 'required|array|min:1',
            'detalle.*.producto_id' => 'required|integer|distinct|exists:productos,id',
            'detalle.*.cantidad' => 'required|integer|min:1|max:10000',
            'detalle.*.numero_receta' => 'nullable|digits_between:1,30',
            'medio_pago' => 'required|in:' . implode(',', array_keys(Venta::MEDIOS_PAGO)),
            'monto_recibido' => 'nullable|required_if:medio_pago,efectivo|integer|min:1|max:99999999',
        ], [
            'detalle.required' => 'La venta no tiene medicamentos.',
            'detalle.*.numero_receta.digits_between' => 'El número de receta debe tener solo números (máximo 30).',
            'monto_recibido.required_if' => 'Ingrese el monto recibido en efectivo.',
        ], [
            'cliente_id' => 'cliente',
            'detalle.*.producto_id' => 'medicamento',
            'detalle.*.cantidad' => 'cantidad',
            'detalle.*.numero_receta' => 'número de receta',
            'medio_pago' => 'medio de pago',
            'monto_recibido' => 'monto recibido',
        ]);

        // Se ordena por producto para bloquear los lotes siempre en el mismo orden
        $lineas = collect($request->detalle)->sortBy('producto_id')->values();

        $productos = Producto::whereIn('id', $lineas->pluck('producto_id'))
            ->get()
            ->keyBy('id');

        // El total se calcula con el precio guardado, no con el que viene de la pantalla
        $total = 0;

        foreach ($lineas as $i => $linea) {
            $producto = $productos[$linea['producto_id']];

            if (!$producto->estado) {
                throw ValidationException::withMessages([
                    'detalle' => $producto->nombre . ' está desactivado y no se puede vender.',
                ]);
            }

            $numeroReceta = trim((string) ($linea['numero_receta'] ?? ''));

            // Receta retenida: el numero de receta es obligatorio (RF-015)
            if ($producto->condicion_venta == Producto::CONDICION_RECETA_RETENIDA && $numeroReceta == '') {
                throw ValidationException::withMessages([
                    'detalle' => 'Falta el número de receta de ' . $producto->nombre . '.',
                ]);
            }

            $total += (int) $linea['cantidad'] * (int) $producto->precio_venta;
        }

        // Pago en efectivo: no se acepta un monto menor al total (RF-017)
        $montoRecibido = null;
        $vuelto = 0;

        if ($request->medio_pago == Venta::PAGO_EFECTIVO) {
            $montoRecibido = (int) $request->monto_recibido;

            if ($montoRecibido < $total) {
                throw ValidationException::withMessages([
                    'monto_recibido' => 'El monto recibido no puede ser menor al total de $' . number_format($total, 0, ',', '.') . '.',
                ]);
            }

            $vuelto = $montoRecibido - $total;
        }

        // Precios con IVA incluido
        $neto = (int) round($total / (1 + Venta::IVA));
        $iva = $total - $neto;

        // Si falta stock o falla cualquier paso, se revierte todo (RF-016)
        $venta = DB::transaction(function () use ($request, $lineas, $productos, $total, $neto, $iva, $montoRecibido, $vuelto) {
            $venta = Venta::create([
                'folio' => Venta::siguienteFolio(),
                'user_id' => Auth::id(),
                'cliente_id' => $request->cliente_id,
                'fecha' => now(),
                'neto' => $neto,
                'iva' => $iva,
                'total' => $total,
                'medio_pago' => $request->medio_pago,
                'monto_recibido' => $montoRecibido,
                'vuelto' => $vuelto,
                'estado' => Venta::ESTADO_PAGADA,
            ]);

            foreach ($lineas as $linea) {
                $producto = $productos[$linea['producto_id']];

                // El numero de receta solo se guarda en receta retenida
                $numeroReceta = null;

                if ($producto->condicion_venta == Producto::CONDICION_RECETA_RETENIDA) {
                    $numeroReceta = trim($linea['numero_receta']);
                }

                Inventario::salidaVenta($venta, $producto, (int) $linea['cantidad'], $numeroReceta);
            }

            return $venta;
        });

        return response()->json([
            'mensaje' => 'Venta registrada correctamente.',
            'id' => $venta->id,
            'folio' => $venta->folio,
            'comprobante' => route('ventas.comprobante', $venta),
            'total' => (int) $venta->total,
            'medio_pago' => $venta->nombre_medio_pago,
            'monto_recibido' => $montoRecibido,
            'vuelto' => (int) $venta->vuelto,
        ]);
    }

    /**
     * El vendedor solo puede ver sus propias ventas.
     */
    private function verificarAcceso(Venta $venta)
    {
        if (!Auth::user()->esAdmin() && $venta->user_id != Auth::id()) {
            abort(403, 'No tiene permiso para ver esta venta.');
        }
    }

    /**
     * Datos del medicamento que necesita el detalle de la venta.
     */
    private function datosProducto($producto)
    {
        // Lotes en orden FEFO para la vista previa del detalle. Al confirmar, el servidor vuelve a asignarlos
        $lotes = [];

        foreach ($producto->lotes as $lote) {
            $lotes[] = [
                'numero_lote' => $lote->numero_lote,
                'vencimiento' => $lote->fecha_vencimiento->format('d-m-Y'),
                'stock' => $lote->stock_actual,
            ];
        }

        return [
            'id' => $producto->id,
            'codigo' => $producto->codigo,
            'codigo_barra' => $producto->codigo_barra,
            'nombre' => $producto->nombre_completo,
            'concentracion' => $producto->concentracion,
            'principio_activo' => $producto->principio_activo,
            'laboratorio' => $producto->laboratorio->nombre,
            'condicion' => $producto->condicion_venta,
            'nombre_condicion' => $producto->nombre_condicion,
            'color_condicion' => $producto->color_condicion,
            'precio' => (int) $producto->precio_venta,
            'stock' => $producto->stock_disponible,
            'lotes' => $lotes,
        ];
    }
}

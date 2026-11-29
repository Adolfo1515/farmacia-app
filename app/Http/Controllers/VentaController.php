<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use App\Models\Producto;
use App\Models\Venta;
use App\Support\Inventario;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class VentaController extends Controller
{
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
            ->with('laboratorio')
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
                ->with('laboratorio')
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
                // El nombre comercial ya trae la concentracion; el laboratorio distingue los bioequivalentes
                $datos['text'] = $producto->nombre . ' - ' . $producto->laboratorio->nombre
                    . ' (' . $producto->principio_activo . ') - Stock: ' . $datos['stock'];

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
                'text' => $cliente->rut . ' - ' . $cliente->nombre,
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
            'detalle.*.cantidad' => 'required|integer|min:1',
            'detalle.*.numero_receta' => 'nullable|max:30',
            'medio_pago' => 'required|in:' . implode(',', array_keys(Venta::MEDIOS_PAGO)),
            'monto_recibido' => 'nullable|required_if:medio_pago,efectivo|integer|min:1',
        ], [
            'detalle.required' => 'La venta no tiene medicamentos.',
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
            'folio' => $venta->folio,
            'total' => (int) $venta->total,
            'medio_pago' => $venta->nombre_medio_pago,
            'monto_recibido' => $montoRecibido,
            'vuelto' => (int) $venta->vuelto,
        ]);
    }

    /**
     * Datos del medicamento que necesita el detalle de la venta.
     */
    private function datosProducto($producto)
    {
        return [
            'id' => $producto->id,
            'codigo_barra' => $producto->codigo_barra,
            'nombre' => $producto->nombre,
            'concentracion' => $producto->concentracion,
            'principio_activo' => $producto->principio_activo,
            'laboratorio' => $producto->laboratorio->nombre,
            'condicion' => $producto->condicion_venta,
            'nombre_condicion' => $producto->nombre_condicion,
            'color_condicion' => $producto->color_condicion,
            'precio' => (int) $producto->precio_venta,
            'stock' => $producto->stock_disponible,
        ];
    }
}

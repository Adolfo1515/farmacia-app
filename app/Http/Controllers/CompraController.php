<?php

namespace App\Http\Controllers;

use App\Models\Compra;
use App\Models\CompraDetalle;
use App\Models\Producto;
use App\Models\Proveedor;
use App\Support\Inventario;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CompraController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $buscar = trim((string) $request->input('buscar'));
        $estado = $request->input('estado');
        $proveedorId = $request->input('proveedor_id');

        $compras = Compra::with('proveedor', 'user')
            ->when($buscar, function ($query) use ($buscar) {
                // Acepta el numero de la orden (OC-000015 o 15) o el folio del documento
                $numero = (int) preg_replace('/[^0-9]/', '', $buscar);

                $query->where(function ($q) use ($buscar, $numero) {
                    $q->where('id', $numero)
                        ->orWhere('numero_documento', $buscar);
                });
            })
            ->when($estado, function ($query) use ($estado) {
                $query->where('estado', $estado);
            })
            ->when($proveedorId, function ($query) use ($proveedorId) {
                $query->where('proveedor_id', $proveedorId);
            })
            ->orderBy('id', 'desc')
            ->paginate(10)
            ->withQueryString();

        $proveedores = Proveedor::orderBy('razon_social')->get(['id', 'razon_social']);
        $estados = Compra::ESTADOS;

        return view('compras.index', compact('compras', 'proveedores', 'estados', 'buscar', 'estado', 'proveedorId'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        // Solo proveedores y medicamentos activos
        $proveedores = Proveedor::activos()->orderBy('razon_social')->get();
        $productos = Producto::activos()->orderBy('nombre')->get();

        return view('compras.create', compact('proveedores', 'productos'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $proveedores = Proveedor::activos()->pluck('id')->implode(',');
        $productos = Producto::activos()->pluck('id')->implode(',');

        $this->validarOrden($request, $proveedores, $productos);

        $compra = DB::transaction(function () use ($request) {
            $compra = Compra::create([
                'proveedor_id' => $request->proveedor_id,
                'user_id' => Auth::id(),
                'fecha' => $request->fecha,
                'estado' => Compra::ESTADO_PENDIENTE,
                'observacion' => $request->observacion,
            ]);

            $this->guardarDetalles($compra, $request->detalle);

            return $compra;
        });

        return redirect()->route('compras.show', $compra)
            ->with('success', 'Orden de compra ' . $compra->numero . ' creada correctamente.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Compra $compra)
    {
        $compra->load('proveedor', 'user', 'detalles.producto.laboratorio', 'lotes.producto');

        return view('compras.show', compact('compra'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Compra $compra)
    {
        if (!$compra->esPendiente()) {
            return redirect()->route('compras.show', $compra)
                ->with('error', 'Solo se puede editar una orden pendiente.');
        }

        $compra->load('detalles');

        // Activos, mas los que ya tiene la orden aunque se hayan desactivado
        $proveedores = Proveedor::activos()
            ->orWhere('id', $compra->proveedor_id)
            ->orderBy('razon_social')
            ->get();

        $productos = Producto::activos()
            ->orWhereIn('id', $compra->detalles->pluck('producto_id'))
            ->orderBy('nombre')
            ->get();

        return view('compras.edit', compact('compra', 'proveedores', 'productos'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Compra $compra)
    {
        if (!$compra->esPendiente()) {
            return redirect()->route('compras.show', $compra)
                ->with('error', 'Solo se puede editar una orden pendiente.');
        }

        $proveedores = Proveedor::activos()
            ->orWhere('id', $compra->proveedor_id)
            ->pluck('id')
            ->implode(',');

        $productos = Producto::activos()
            ->orWhereIn('id', $compra->detalles()->pluck('producto_id'))
            ->pluck('id')
            ->implode(',');

        $this->validarOrden($request, $proveedores, $productos);

        DB::transaction(function () use ($request, $compra) {
            $compra->update([
                'proveedor_id' => $request->proveedor_id,
                'fecha' => $request->fecha,
                'observacion' => $request->observacion,
            ]);

            // Mientras esta pendiente no afecta el stock: se reemplaza el detalle completo
            $compra->detalles()->delete();

            $this->guardarDetalles($compra, $request->detalle);
        });

        return redirect()->route('compras.show', $compra)
            ->with('success', 'Orden de compra ' . $compra->numero . ' actualizada correctamente.');
    }

    /**
     * Anula una orden pendiente. No se elimina: queda con estado anulada.
     */
    public function anular(Compra $compra)
    {
        if (!$compra->esPendiente()) {
            return redirect()->route('compras.show', $compra)
                ->with('error', 'Solo se puede anular una orden pendiente.');
        }

        $compra->estado = Compra::ESTADO_ANULADA;
        $compra->save();

        return redirect()->route('compras.show', $compra)
            ->with('success', 'Orden de compra ' . $compra->numero . ' anulada.');
    }

    /**
     * Orden de compra en PDF para enviar al proveedor.
     */
    public function pdf(Compra $compra)
    {
        $compra->load('proveedor', 'user', 'detalles.producto.laboratorio');

        $pdf = Pdf::loadView('compras.pdf', compact('compra'));

        return $pdf->stream($compra->numero . '.pdf');
    }

    /**
     * Formulario de recepcion: documento, folio y un lote por cada linea de la orden.
     */
    public function recepcion(Compra $compra)
    {
        if (!$compra->esPendiente()) {
            return redirect()->route('compras.show', $compra)
                ->with('error', 'Solo se puede recepcionar una orden pendiente.');
        }

        $compra->load('proveedor', 'detalles.producto');
        $documentos = Compra::DOCUMENTOS;

        return view('compras.recepcion', compact('compra', 'documentos'));
    }

    /**
     * Guarda la recepcion: crea los lotes activos con su movimiento entrada_compra
     * y deja la orden recibida, todo en una transaccion (RF-009).
     */
    public function recepcionar(Request $request, Compra $compra)
    {
        if (!$compra->esPendiente()) {
            return redirect()->route('compras.show', $compra)
                ->with('error', 'Solo se puede recepcionar una orden pendiente.');
        }

        $request->merge([
            'numero_documento' => trim((string) $request->numero_documento),
        ]);

        // El vencimiento se acepta hasta 10 anios desde hoy
        $vencimientoMaximo = now()->addYears(10)->toDateString();

        $reglas = [
            'tipo_documento' => 'required|in:factura,guia',
            'numero_documento' => 'required|digits_between:1,30',
            'fecha_recepcion' => 'required|date|before_or_equal:today',
        ];

        // Una regla por cada linea de la orden: todas deben venir completas.
        // No se puede recibir mas de lo pedido en la orden
        foreach ($compra->detalles as $detalle) {
            $reglas['lineas.' . $detalle->id . '.numero_lote'] = 'required|max:50';
            $reglas['lineas.' . $detalle->id . '.fecha_vencimiento'] = 'required|date|after:today|before_or_equal:' . $vencimientoMaximo;
            $reglas['lineas.' . $detalle->id . '.cantidad'] = 'required|integer|min:1|max:' . $detalle->cantidad;
            $reglas['lineas.' . $detalle->id . '.costo'] = 'required|integer|min:1|max:9999999';
        }

        $request->validate($reglas, [
            'numero_documento.digits_between' => 'El folio solo puede contener números (hasta 30 dígitos).',
            'fecha_recepcion.before_or_equal' => 'La fecha de recepción no puede ser posterior a hoy.',
            'lineas.*.fecha_vencimiento.after' => 'El vencimiento debe ser posterior a hoy.',
            'lineas.*.fecha_vencimiento.before_or_equal' => 'El vencimiento no puede ser mayor a 10 años desde hoy.',
            'lineas.*.cantidad.max' => 'La cantidad recibida no puede ser mayor que la pedida (:max).',
        ], [
            'tipo_documento' => 'tipo de documento',
            'numero_documento' => 'folio',
            'fecha_recepcion' => 'fecha de recepción',
            'lineas.*.numero_lote' => 'número de lote',
            'lineas.*.fecha_vencimiento' => 'vencimiento',
            'lineas.*.cantidad' => 'cantidad recibida',
            'lineas.*.costo' => 'costo',
        ]);

        // El costo neto de cada lote no puede superar el precio de venta neto del medicamento
        $costos = [];

        foreach ($compra->detalles as $detalle) {
            $costos['lineas.' . $detalle->id . '.costo'] = [$detalle->producto, $request->input('lineas.' . $detalle->id . '.costo')];
        }

        $this->validarCostos($costos);

        // El mismo documento del mismo proveedor no se puede ingresar dos veces
        $repetido = Compra::where('proveedor_id', $compra->proveedor_id)
            ->where('tipo_documento', $request->tipo_documento)
            ->where('numero_documento', $request->numero_documento)
            ->where('estado', Compra::ESTADO_RECIBIDA)
            ->exists();

        if ($repetido) {
            return back()->withInput()
                ->withErrors(['numero_documento' => 'Este documento ya fue recepcionado para el proveedor.']);
        }

        DB::transaction(function () use ($request, $compra) {
            // Se bloquea la orden para que no se recepcione dos veces al mismo tiempo
            $compra = Compra::lockForUpdate()->find($compra->id);

            if (!$compra->esPendiente()) {
                abort(409, 'La orden ya no está pendiente.');
            }

            $compra->tipo_documento = $request->tipo_documento;
            $compra->numero_documento = $request->numero_documento;
            $compra->fecha_recepcion = $request->fecha_recepcion;

            $total = 0;

            foreach ($compra->detalles as $detalle) {
                $linea = $request->input('lineas.' . $detalle->id);

                Inventario::entradaCompra(
                    $compra,
                    $detalle->producto_id,
                    strtoupper(trim($linea['numero_lote'])),
                    $linea['fecha_vencimiento'],
                    (int) $linea['cantidad'],
                    (int) $linea['costo']
                );

                $total += (int) $linea['cantidad'] * (int) $linea['costo'];
            }

            // El total queda con lo efectivamente recibido segun el documento
            $compra->total = $total;
            $compra->estado = Compra::ESTADO_RECIBIDA;
            $compra->save();
        });

        return redirect()->route('compras.show', $compra)
            ->with('success', 'Orden ' . $compra->numero . ' recepcionada. Se ingresaron los lotes al inventario.');
    }

    /**
     * Valida la cabecera y el detalle de la orden (crear y editar).
     */
    private function validarOrden(Request $request, $proveedores, $productos)
    {
        // La fecha de la orden se acepta desde un anio atras hasta un anio adelante
        $fechaDesde = now()->subYear()->toDateString();
        $fechaHasta = now()->addYear()->toDateString();

        $request->validate([
            'proveedor_id' => 'required|in:' . $proveedores,
            'fecha' => 'required|date|after_or_equal:' . $fechaDesde . '|before_or_equal:' . $fechaHasta,
            'observacion' => 'nullable|max:1000',
            'detalle' => 'required|array|min:1',
            'detalle.*.producto_id' => 'required|distinct|in:' . $productos,
            'detalle.*.cantidad' => 'required|integer|min:1|max:100000',
            'detalle.*.costo' => 'required|integer|min:1|max:9999999',
        ], [
            'fecha.after_or_equal' => 'La fecha de la orden no puede ser anterior a un año.',
            'fecha.before_or_equal' => 'La fecha de la orden no puede ser posterior a un año.',
            'detalle.required' => 'Debe agregar al menos un medicamento a la orden.',
            'detalle.*.producto_id.distinct' => 'El medicamento está repetido en la orden.',
        ], [
            'proveedor_id' => 'proveedor',
            'detalle.*.producto_id' => 'medicamento',
            'detalle.*.cantidad' => 'cantidad',
            'detalle.*.costo' => 'costo',
        ]);

        // El costo neto de cada linea no puede superar el precio de venta neto del medicamento
        $productos = Producto::whereIn('id', collect($request->detalle)->pluck('producto_id'))
            ->get()
            ->keyBy('id');

        $costos = [];

        foreach ($request->detalle as $i => $linea) {
            $costos['detalle.' . $i . '.costo'] = [$productos[$linea['producto_id']], $linea['costo']];
        }

        $this->validarCostos($costos);
    }

    /**
     * Revisa que el costo neto no supere el precio de venta sin IVA del medicamento (RF-009).
     * Recibe por cada campo el producto y el costo ingresado. Si alguno no cumple, vuelve al formulario
     * con el mensaje bajo ese campo.
     */
    private function validarCostos($costos)
    {
        $errores = [];

        foreach ($costos as $campo => $datos) {
            $producto = $datos[0];
            $costo = (int) $datos[1];

            if ($costo > $producto->precio_neto) {
                $errores[$campo] = 'El costo neto ($' . number_format($costo, 0, ',', '.') . ') no puede superar el precio de venta neto de '
                    . $producto->nombre_completo . ' ($' . number_format($producto->precio_neto, 0, ',', '.') . ').';
            }
        }

        if ($errores) {
            throw ValidationException::withMessages($errores);
        }
    }

    /**
     * Crea las lineas de la orden y actualiza su total.
     */
    private function guardarDetalles(Compra $compra, $detalle)
    {
        $total = 0;

        foreach ($detalle as $linea) {
            $subtotal = (int) $linea['cantidad'] * (int) $linea['costo'];

            CompraDetalle::create([
                'compra_id' => $compra->id,
                'producto_id' => $linea['producto_id'],
                'cantidad' => $linea['cantidad'],
                'costo_unitario' => $linea['costo'],
                'subtotal' => $subtotal,
            ]);

            $total += $subtotal;
        }

        $compra->total = $total;
        $compra->save();
    }
}

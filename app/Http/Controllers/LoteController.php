<?php

namespace App\Http\Controllers;

use App\Models\Bitacora;
use App\Models\Lote;
use App\Models\Producto;
use Illuminate\Http\Request;

class LoteController extends Controller
{
    /**
     * Inventario por lotes con dias para vencer y semaforo (RF-010).
     */
    public function index(Request $request)
    {
        $productoId = $request->input('producto_id');
        $color = $request->input('color');
        $estado = $request->input('estado');

        // Solo se aceptan colores y estados conocidos
        if (!array_key_exists($color, Lote::SEMAFORO)) {
            $color = null;
        }

        if (!array_key_exists($estado, Lote::ESTADOS)) {
            $estado = null;
        }

        $lotes = Lote::with('producto.laboratorio', 'compra')
            ->when($productoId, function ($query) use ($productoId) {
                $query->where('producto_id', $productoId);
            })
            ->when($color, function ($query) use ($color) {
                $query->semaforo($color);
            })
            ->when($estado, function ($query) use ($estado) {
                $query->estadoActual($estado);
            }, function ($query) {
                // Sin filtro de estado no se muestran los agotados
                $query->where('estado', '!=', Lote::ESTADO_AGOTADO);
            })
            ->orderBy('fecha_vencimiento')
            ->orderBy('id')
            ->paginate(15)
            ->withQueryString();

        $productos = Producto::orderBy('nombre')->get(['id', 'codigo', 'nombre', 'concentracion']);
        $semaforo = Lote::SEMAFORO;
        $estados = Lote::ESTADOS;

        return view('lotes.index', compact('lotes', 'productos', 'semaforo', 'estados', 'productoId', 'color', 'estado'));
    }

    /**
     * Marca un lote en cuarentena o lo libera (RF-011). Queda en la bitacora.
     */
    public function cuarentena(Request $request, Lote $lote)
    {
        $lote->load('producto');

        $descripcion = 'Lote ' . $lote->numero_lote . ' de ' . $lote->producto->nombre . ' (' . $lote->producto->codigo . ')';

        // Liberar
        if ($lote->estado == Lote::ESTADO_CUARENTENA) {
            if ($lote->estaVencido()) {
                $lote->estado = Lote::ESTADO_VENCIDO;
            } elseif ($lote->stock_actual > 0) {
                $lote->estado = Lote::ESTADO_ACTIVO;
            } else {
                $lote->estado = Lote::ESTADO_AGOTADO;
            }

            $lote->save();

            Bitacora::registrar('lote_cuarentena', $descripcion . ' liberado. Queda ' . strtolower($lote->nombre_estado));

            return redirect()->back()
                ->with('success', 'Lote ' . $lote->numero_lote . ' liberado de cuarentena.');
        }

        // Marcar: solo lotes activos y sin vencer
        if ($lote->estado != Lote::ESTADO_ACTIVO || $lote->estaVencido()) {
            return redirect()->back()
                ->with('error', 'Solo se puede poner en cuarentena un lote activo y sin vencer.');
        }

        $request->validate([
            'motivo' => 'required|string|max:200',
        ], [], [
            'motivo' => 'motivo',
        ]);

        $lote->estado = Lote::ESTADO_CUARENTENA;
        $lote->save();

        Bitacora::registrar('lote_cuarentena', $descripcion . ' en cuarentena. Motivo: ' . $request->motivo);

        return redirect()->back()
            ->with('success', 'Lote ' . $lote->numero_lote . ' marcado en cuarentena.');
    }
}

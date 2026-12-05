<?php

namespace App\Http\Controllers;

use App\Models\Bitacora;
use App\Models\Lote;
use App\Models\Movimiento;
use App\Support\Inventario;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AjusteController extends Controller
{
    /**
     * Formulario de ajuste de inventario y mermas (RF-021). Solo administrador.
     */
    public function create(Request $request)
    {
        $loteId = $request->input('lote_id');

        // Lotes con stock y, si viene desde el inventario, el lote elegido aunque este agotado
        $lotes = Lote::with('producto')
            ->where(function ($query) use ($loteId) {
                $query->where('stock_actual', '>', 0);

                if ($loteId) {
                    $query->orWhere('id', $loteId);
                }
            })
            ->get()
            ->sortBy(function ($lote) {
                return $lote->producto->nombre . ' ' . $lote->fecha_vencimiento->format('Ymd');
            });

        $tipos = Movimiento::TIPOS_AJUSTE;

        return view('ajustes.create', compact('lotes', 'tipos', 'loteId'));
    }

    /**
     * Registra el ajuste: actualiza el stock del lote, deja el movimiento con su saldo y el evento en la bitacora.
     */
    public function store(Request $request)
    {
        $request->validate([
            'lote_id' => 'required|integer|exists:lotes,id',
            'tipo' => ['required', Rule::in(array_keys(Movimiento::TIPOS_AJUSTE))],
            'cantidad' => 'required|integer|min:1|max:100000',
            'justificacion' => 'required|string|max:255',
        ], [], [
            'lote_id' => 'lote',
            'tipo' => 'tipo de ajuste',
            'cantidad' => 'cantidad',
            'justificacion' => 'justificación',
        ]);

        $justificacion = trim($request->justificacion);

        $lote = DB::transaction(function () use ($request, $justificacion) {
            $lote = Inventario::ajuste($request->lote_id, $request->tipo, (int) $request->cantidad, $justificacion, Auth::id());

            Bitacora::registrar('ajuste_inventario', Movimiento::TIPOS[$request->tipo] . ' de ' . $request->cantidad
                . ' u. en lote ' . $lote->numero_lote . ' de ' . $lote->producto->nombre . ' (' . $lote->producto->codigo . ')'
                . '. Saldo: ' . $lote->stock_actual . '. Justificación: ' . $justificacion);

            return $lote;
        });

        return redirect()->route('kardex.index', ['producto_id' => $lote->producto_id, 'lote_id' => $lote->id])
            ->with('success', Movimiento::TIPOS[$request->tipo] . ' registrado. El lote ' . $lote->numero_lote
                . ' queda con ' . $lote->stock_actual . ' unidades.');
    }
}

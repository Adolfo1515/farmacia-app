<?php

namespace App\Http\Controllers;

use App\Models\Lote;
use App\Models\Movimiento;
use App\Models\Producto;
use App\Models\User;
use Illuminate\Http\Request;

class KardexController extends Controller
{
    /**
     * Kardex de movimientos en orden cronologico (RF-020). Solo lectura: los movimientos no se editan ni se eliminan.
     */
    public function index(Request $request)
    {
        $productoId = $request->input('producto_id');
        $loteId = $request->input('lote_id');
        $desde = $request->input('desde');
        $hasta = $request->input('hasta');
        $tipo = $request->input('tipo');
        $userId = $request->input('user_id');

        // Solo se aceptan tipos conocidos
        if (!array_key_exists($tipo, Movimiento::TIPOS)) {
            $tipo = null;
        }

        $movimientos = Movimiento::with('producto', 'lote', 'user', 'compra', 'venta')
            ->when($productoId, function ($query) use ($productoId) {
                $query->where('producto_id', $productoId);
            })
            ->when($loteId, function ($query) use ($loteId) {
                $query->where('lote_id', $loteId);
            })
            ->when($desde, function ($query) use ($desde) {
                $query->whereDate('created_at', '>=', $desde);
            })
            ->when($hasta, function ($query) use ($hasta) {
                $query->whereDate('created_at', '<=', $hasta);
            })
            ->when($tipo, function ($query) use ($tipo) {
                $query->where('tipo', $tipo);
            })
            ->when($userId, function ($query) use ($userId) {
                $query->where('user_id', $userId);
            })
            ->orderBy('created_at')
            ->orderBy('id')
            ->paginate(25)
            ->withQueryString();

        $productos = Producto::orderBy('nombre')->get(['id', 'codigo', 'nombre']);

        // Los lotes se listan solo cuando se elige un medicamento
        $lotes = collect();

        if ($productoId) {
            $lotes = Lote::where('producto_id', $productoId)
                ->orderBy('fecha_vencimiento')
                ->get(['id', 'numero_lote', 'fecha_vencimiento', 'stock_actual']);
        }

        $usuarios = User::orderBy('name')->get(['id', 'name']);
        $tipos = Movimiento::TIPOS;

        return view('kardex.index', compact('movimientos', 'productos', 'lotes', 'usuarios', 'tipos',
            'productoId', 'loteId', 'desde', 'hasta', 'tipo', 'userId'));
    }
}

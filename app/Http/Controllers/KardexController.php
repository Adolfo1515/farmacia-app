<?php

namespace App\Http\Controllers;

use App\Models\Lote;
use App\Models\Movimiento;
use App\Models\Producto;
use App\Models\User;
use App\Support\Inventario;
use Illuminate\Http\Request;

class KardexController extends Controller
{
    /**
     * Saldo del medicamento despues de cada movimiento: suma el ultimo saldo de cada uno de sus lotes
     * hasta ese movimiento. Se calcula al leer, asi no puede quedar distinto al saldo de los lotes.
     */
    const SQL_SALDO_PRODUCTO = '(select coalesce(sum(m2.saldo), 0) from movimientos m2
        where m2.producto_id = movimientos.producto_id
        and m2.id = (select max(m3.id) from movimientos m3 where m3.lote_id = m2.lote_id and m3.id <= movimientos.id))';

    /**
     * Kardex de movimientos (RF-020). Solo lectura: los movimientos no se editan ni se eliminan.
     * Por defecto muestra primero lo mas reciente; con orden=asc se ve en orden cronologico.
     */
    public function index(Request $request)
    {
        $productoId = $request->input('producto_id');
        $loteId = $request->input('lote_id');
        $desde = $request->input('desde');
        $hasta = $request->input('hasta');
        $tipo = $request->input('tipo');
        $userId = $request->input('user_id');
        $orden = $request->input('orden') == 'asc' ? 'asc' : 'desc';

        // Solo se aceptan tipos conocidos
        if (!array_key_exists($tipo, Movimiento::TIPOS)) {
            $tipo = null;
        }

        $consulta = Movimiento::query()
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
            });

        // Los movimientos se guardan en orden, por eso el id sirve como orden cronologico
        $movimientos = (clone $consulta)
            ->with('producto', 'lote', 'user', 'compra', 'venta')
            ->select('movimientos.*')
            ->selectRaw(self::SQL_SALDO_PRODUCTO . ' as saldo_producto')
            ->orderBy('id', $orden)
            ->paginate(25)
            ->withQueryString();

        $productos = Producto::orderBy('nombre')->get(['id', 'codigo', 'nombre']);

        // Los lotes y el resumen se muestran solo cuando se elige un medicamento
        $lotes = collect();
        $producto = null;
        $resumen = null;

        if ($productoId) {
            $producto = Producto::find($productoId);

            $lotes = Lote::where('producto_id', $productoId)
                ->orderBy('fecha_vencimiento')
                ->get(['id', 'numero_lote', 'fecha_vencimiento', 'stock_actual']);
        }

        if ($producto) {
            $resumen = [
                // Stock fisico: todos los lotes, incluidos los vencidos y en cuarentena
                'stock' => (int) Lote::where('producto_id', $producto->id)->sum('stock_actual'),
                // Lo que se puede vender: lotes activos y sin vencer
                'disponible' => Inventario::stockDisponible($producto->id),
                // Totales del periodo y filtros elegidos
                'entradas' => (int) (clone $consulta)->whereNotIn('tipo', Movimiento::TIPOS_RESTAN)->sum('cantidad'),
                'salidas' => (int) (clone $consulta)->whereIn('tipo', Movimiento::TIPOS_RESTAN)->sum('cantidad'),
            ];
        }

        $usuarios = User::orderBy('name')->get(['id', 'name']);
        $tipos = Movimiento::TIPOS;

        return view('kardex.index', compact('movimientos', 'productos', 'lotes', 'usuarios', 'tipos', 'producto',
            'resumen', 'productoId', 'loteId', 'desde', 'hasta', 'tipo', 'userId', 'orden'));
    }
}

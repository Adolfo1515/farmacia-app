<?php

namespace App\Support;

use App\Models\Lote;
use App\Models\Movimiento;
use Illuminate\Support\Facades\Auth;

/**
 * Operaciones de stock por lotes. Cada metodo actualiza el lote y deja su movimiento con el saldo.
 * Se llama desde el controlador dentro de DB::transaction().
 */
class Inventario
{
    /**
     * Stock disponible de un medicamento: lotes activos y sin vencer.
     */
    public static function stockDisponible($productoId)
    {
        return (int) Lote::where('producto_id', $productoId)
            ->disponibles()
            ->sum('stock_actual');
    }

    /**
     * Marca como vencidos los lotes activos o en cuarentena cuya fecha ya paso (RF-011).
     * Lo usa el comando diario lotes:vencer. Devuelve cuantos lotes cambio.
     * No genera movimiento: el stock del lote no cambia, solo deja de estar disponible.
     */
    public static function marcarVencidos()
    {
        return Lote::whereIn('estado', [Lote::ESTADO_ACTIVO, Lote::ESTADO_CUARENTENA])
            ->whereDate('fecha_vencimiento', '<=', now()->toDateString())
            ->update(['estado' => Lote::ESTADO_VENCIDO]);
    }

    /**
     * Entrada por compra: crea el lote activo y su movimiento entrada_compra.
     */
    public static function entradaCompra($compra, $productoId, $numeroLote, $fechaVencimiento, $cantidad, $costo)
    {
        $lote = Lote::create([
            'producto_id' => $productoId,
            'compra_id' => $compra->id,
            'numero_lote' => $numeroLote,
            'fecha_vencimiento' => $fechaVencimiento,
            'cantidad_inicial' => $cantidad,
            'stock_actual' => $cantidad,
            'costo_unitario' => $costo,
            'estado' => Lote::ESTADO_ACTIVO,
        ]);

        Movimiento::create([
            'producto_id' => $productoId,
            'lote_id' => $lote->id,
            // En los seeders no hay sesion: se usa quien creo la orden
            'user_id' => Auth::id() ?? $compra->user_id,
            'tipo' => Movimiento::TIPO_ENTRADA_COMPRA,
            'cantidad' => $cantidad,
            'saldo' => $lote->stock_actual,
            'compra_id' => $compra->id,
            'observacion' => $compra->numero . ' - ' . $compra->nombre_documento . ' ' . $compra->numero_documento,
        ]);

        return $lote;
    }
}

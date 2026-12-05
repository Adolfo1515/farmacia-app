<?php

namespace App\Support;

use App\Models\Lote;
use App\Models\Movimiento;
use App\Models\VentaDetalle;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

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

    /**
     * Salida por venta con asignacion FEFO (RF-014): descuenta primero del lote que vence antes y,
     * si no alcanza, sigue con el siguiente. Nunca toma lotes vencidos ni en cuarentena.
     * Por cada lote usado deja una fila en venta_detalles y su movimiento salida_venta con el saldo.
     * Si no hay stock suficiente lanza un error de validacion y la transaccion completa se revierte.
     */
    public static function salidaVenta($venta, $producto, $cantidad, $numeroReceta = null)
    {
        // Se bloquean los lotes del producto hasta terminar la venta (RF-016)
        $lotes = Lote::where('producto_id', $producto->id)
            ->disponibles()
            ->where('stock_actual', '>', 0)
            ->orderBy('fecha_vencimiento')
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        $disponible = $lotes->sum('stock_actual');

        if ($disponible < $cantidad) {
            throw ValidationException::withMessages([
                'detalle' => 'Stock insuficiente de ' . $producto->nombre . ': se pidieron ' . $cantidad
                    . ' y hay ' . $disponible . ' disponibles.',
            ]);
        }

        $pendiente = $cantidad;

        foreach ($lotes as $lote) {
            if ($pendiente == 0) {
                break;
            }

            $sacar = min($pendiente, $lote->stock_actual);

            $lote->stock_actual = $lote->stock_actual - $sacar;

            if ($lote->stock_actual == 0) {
                $lote->estado = Lote::ESTADO_AGOTADO;
            }

            $lote->save();

            VentaDetalle::create([
                'venta_id' => $venta->id,
                'producto_id' => $producto->id,
                'lote_id' => $lote->id,
                'cantidad' => $sacar,
                'precio_unitario' => $producto->precio_venta,
                'subtotal' => $sacar * $producto->precio_venta,
                'numero_receta' => $numeroReceta,
            ]);

            Movimiento::create([
                'producto_id' => $producto->id,
                'lote_id' => $lote->id,
                'user_id' => $venta->user_id,
                'tipo' => Movimiento::TIPO_SALIDA_VENTA,
                'cantidad' => $sacar,
                'saldo' => $lote->stock_actual,
                'venta_id' => $venta->id,
                'observacion' => 'Venta folio ' . $venta->folio,
            ]);

            $pendiente = $pendiente - $sacar;
        }
    }

    /**
     * Entrada por anulacion de una venta (RF-019): devuelve cada linea del detalle a su lote de origen
     * y deja su movimiento entrada_anulacion con el saldo.
     * Un lote agotado vuelve a activo si no esta vencido. Los lotes en cuarentena o vencidos mantienen su estado.
     */
    public static function entradaAnulacion($venta, $userId)
    {
        $detalles = $venta->detalles()->orderBy('lote_id')->get();

        foreach ($detalles as $detalle) {
            // Se bloquea el lote para que una venta al mismo tiempo no lea un stock desactualizado
            $lote = Lote::lockForUpdate()->find($detalle->lote_id);

            $lote->stock_actual = $lote->stock_actual + $detalle->cantidad;

            if ($lote->estado == Lote::ESTADO_AGOTADO) {
                $lote->estado = $lote->estaVencido() ? Lote::ESTADO_VENCIDO : Lote::ESTADO_ACTIVO;
            }

            $lote->save();

            Movimiento::create([
                'producto_id' => $detalle->producto_id,
                'lote_id' => $lote->id,
                'user_id' => $userId,
                'tipo' => Movimiento::TIPO_ENTRADA_ANULACION,
                'cantidad' => $detalle->cantidad,
                'saldo' => $lote->stock_actual,
                'venta_id' => $venta->id,
                'observacion' => 'Anulación venta folio ' . $venta->folio,
            ]);
        }
    }

    /**
     * Ajuste de inventario o merma de un lote (RF-021). Lo hace solo el administrador con una justificacion.
     * Las mermas y el ajuste de salida restan; el ajuste de entrada suma. Nunca deja stock negativo.
     * Si el lote llega a 0 queda agotado; si un lote agotado vuelve a tener stock, queda activo o vencido.
     */
    public static function ajuste($loteId, $tipo, $cantidad, $justificacion, $userId)
    {
        // Se bloquea el lote para que una venta al mismo tiempo no lea un stock desactualizado
        $lote = Lote::with('producto')->lockForUpdate()->findOrFail($loteId);

        if (in_array($tipo, Movimiento::TIPOS_RESTAN)) {
            if ($cantidad > $lote->stock_actual) {
                throw ValidationException::withMessages([
                    'cantidad' => 'El ajuste deja stock negativo: el lote ' . $lote->numero_lote . ' tiene '
                        . $lote->stock_actual . ' unidades y se quieren descontar ' . $cantidad . '.',
                ]);
            }

            $lote->stock_actual = $lote->stock_actual - $cantidad;

            if ($lote->stock_actual == 0) {
                $lote->estado = Lote::ESTADO_AGOTADO;
            }
        } else {
            $lote->stock_actual = $lote->stock_actual + $cantidad;

            if ($lote->estado == Lote::ESTADO_AGOTADO) {
                $lote->estado = $lote->estaVencido() ? Lote::ESTADO_VENCIDO : Lote::ESTADO_ACTIVO;
            }
        }

        $lote->save();

        Movimiento::create([
            'producto_id' => $lote->producto_id,
            'lote_id' => $lote->id,
            'user_id' => $userId,
            'tipo' => $tipo,
            'cantidad' => $cantidad,
            'saldo' => $lote->stock_actual,
            'observacion' => $justificacion,
        ]);

        return $lote;
    }
}

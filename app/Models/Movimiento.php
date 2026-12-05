<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Movimiento extends Model
{
    protected $table = 'movimientos';

    // Los movimientos no se editan: solo tienen fecha de creacion
    const UPDATED_AT = null;

    const TIPO_ENTRADA_COMPRA = 'entrada_compra';
    const TIPO_SALIDA_VENTA = 'salida_venta';
    const TIPO_ENTRADA_ANULACION = 'entrada_anulacion';
    const TIPO_MERMA_VENCIMIENTO = 'merma_vencimiento';
    const TIPO_MERMA_ROTURA = 'merma_rotura';
    const TIPO_AJUSTE_ENTRADA = 'ajuste_entrada';
    const TIPO_AJUSTE_SALIDA = 'ajuste_salida';

    // Nombres que se muestran en pantalla
    const TIPOS = [
        'entrada_compra' => 'Entrada por compra',
        'salida_venta' => 'Salida por venta',
        'entrada_anulacion' => 'Entrada por anulación',
        'merma_vencimiento' => 'Merma por vencimiento',
        'merma_rotura' => 'Merma por rotura',
        'ajuste_entrada' => 'Ajuste de entrada',
        'ajuste_salida' => 'Ajuste de salida',
    ];

    // Tipos que el administrador puede registrar a mano (RF-021)
    const TIPOS_AJUSTE = [
        'merma_rotura' => 'Merma por rotura',
        'merma_vencimiento' => 'Merma por vencimiento',
        'ajuste_entrada' => 'Ajuste de entrada',
        'ajuste_salida' => 'Ajuste de salida',
    ];

    // Tipos que descuentan stock del lote. El resto suma
    const TIPOS_RESTAN = ['salida_venta', 'merma_vencimiento', 'merma_rotura', 'ajuste_salida'];

    protected $fillable = [
        'producto_id',
        'lote_id',
        'user_id',
        'tipo',
        'cantidad',
        'saldo',
        'compra_id',
        'venta_id',
        'observacion',
    ];

    protected $casts = [
        'cantidad' => 'integer',
        'saldo' => 'integer',
        'created_at' => 'datetime',
    ];

    //Relacion uno a muchos inversa
    public function producto()
    {
        return $this->belongsTo(Producto::class);
    }

    //Relacion uno a muchos inversa
    public function lote()
    {
        return $this->belongsTo(Lote::class);
    }

    //Relacion uno a muchos inversa
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    //Relacion uno a muchos inversa
    public function compra()
    {
        return $this->belongsTo(Compra::class);
    }

    //Relacion uno a muchos inversa
    public function venta()
    {
        return $this->belongsTo(Venta::class);
    }

    public function esSalida()
    {
        return in_array($this->tipo, self::TIPOS_RESTAN);
    }

    public function getNombreTipoAttribute()
    {
        return self::TIPOS[$this->tipo] ?? $this->tipo;
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VentaDetalle extends Model
{
    protected $table = 'venta_detalles';

    protected $fillable = [
        'venta_id',
        'producto_id',
        'lote_id',
        'cantidad',
        'precio_unitario',
        'subtotal',
        'numero_receta',
    ];

    protected $casts = [
        'cantidad' => 'integer',
        'precio_unitario' => 'decimal:2',
        'subtotal' => 'decimal:2',
    ];

    //Relacion uno a muchos inversa
    public function venta()
    {
        return $this->belongsTo(Venta::class);
    }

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
}

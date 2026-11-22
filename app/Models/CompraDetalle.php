<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CompraDetalle extends Model
{
    protected $table = 'compra_detalles';

    protected $fillable = [
        'compra_id',
        'producto_id',
        'cantidad',
        'costo_unitario',
        'subtotal',
    ];

    protected $casts = [
        'cantidad' => 'integer',
        'costo_unitario' => 'decimal:2',
        'subtotal' => 'decimal:2',
    ];

    //Relacion uno a muchos inversa
    public function compra()
    {
        return $this->belongsTo(Compra::class);
    }

    //Relacion uno a muchos inversa
    public function producto()
    {
        return $this->belongsTo(Producto::class);
    }
}

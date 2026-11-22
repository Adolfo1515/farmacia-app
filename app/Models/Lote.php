<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Lote extends Model
{
    protected $table = 'lotes';

    const ESTADO_ACTIVO = 'activo';
    const ESTADO_AGOTADO = 'agotado';
    const ESTADO_VENCIDO = 'vencido';
    const ESTADO_CUARENTENA = 'cuarentena';

    // Nombres que se muestran en pantalla
    const ESTADOS = [
        'activo' => 'Activo',
        'agotado' => 'Agotado',
        'vencido' => 'Vencido',
        'cuarentena' => 'Cuarentena',
    ];

    protected $fillable = [
        'producto_id',
        'compra_id',
        'numero_lote',
        'fecha_vencimiento',
        'cantidad_inicial',
        'stock_actual',
        'costo_unitario',
        'estado',
    ];

    protected $casts = [
        'fecha_vencimiento' => 'date',
        'cantidad_inicial' => 'integer',
        'stock_actual' => 'integer',
        'costo_unitario' => 'decimal:2',
    ];

    //Relacion uno a muchos inversa
    public function producto()
    {
        return $this->belongsTo(Producto::class);
    }

    //Relacion uno a muchos inversa
    public function compra()
    {
        return $this->belongsTo(Compra::class);
    }

    //Relacion uno a muchos
    public function movimientos()
    {
        return $this->hasMany(Movimiento::class);
    }

    // Lotes que suman al stock disponible: activos y sin vencer, aunque el comando diario no haya corrido
    public function scopeDisponibles($query)
    {
        return $query->where('estado', self::ESTADO_ACTIVO)
            ->whereDate('fecha_vencimiento', '>', now()->toDateString());
    }

    public function getNombreEstadoAttribute()
    {
        return self::ESTADOS[$this->estado] ?? $this->estado;
    }
}

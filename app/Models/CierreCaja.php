<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CierreCaja extends Model
{
    protected $table = 'cierres_caja';

    protected $fillable = [
        'user_id',
        'fecha_cierre',
        'cantidad_ventas',
        'total_efectivo',
        'total_debito',
        'total_credito',
        'total_transferencia',
        'total_general',
        'efectivo_contado',
        'diferencia',
        'observacion',
    ];

    protected $casts = [
        'fecha_cierre' => 'datetime',
        'cantidad_ventas' => 'integer',
        'total_efectivo' => 'decimal:2',
        'total_debito' => 'decimal:2',
        'total_credito' => 'decimal:2',
        'total_transferencia' => 'decimal:2',
        'total_general' => 'decimal:2',
        'efectivo_contado' => 'decimal:2',
        'diferencia' => 'decimal:2',
    ];

    //Relacion uno a muchos inversa
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    //Relacion uno a muchos
    public function ventas()
    {
        return $this->hasMany(Venta::class);
    }

    // Total guardado de un medio de pago de Venta::MEDIOS_PAGO
    public function totalMedio($medio)
    {
        return $this->{'total_' . $medio} ?? 0;
    }

    // Cuadrado, Sobrante o Faltante segun la diferencia
    public function getTipoDiferenciaAttribute()
    {
        if ($this->diferencia > 0) {
            return 'Sobrante';
        }

        if ($this->diferencia < 0) {
            return 'Faltante';
        }

        return 'Cuadrado';
    }

    public function getColorDiferenciaAttribute()
    {
        if ($this->diferencia > 0) {
            return 'bg-warning';
        }

        if ($this->diferencia < 0) {
            return 'bg-danger';
        }

        return 'bg-success';
    }
}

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

    // Color del badge de cada estado
    const COLORES_ESTADO = [
        'activo' => 'bg-success',
        'agotado' => 'bg-secondary',
        'vencido' => 'bg-dark',
        'cuarentena' => 'bg-info',
    ];

    // Semaforo de vencimiento (RF-010): nombre, color del badge y rango de dias para vencer [desde, hasta]
    const SEMAFORO = [
        'verde' => ['nombre' => 'Verde', 'color' => 'bg-success', 'desde' => 91, 'hasta' => null, 'texto' => 'Más de 90 días'],
        'amarillo' => ['nombre' => 'Amarillo', 'color' => 'bg-warning', 'desde' => 61, 'hasta' => 90, 'texto' => '61 a 90 días'],
        'naranja' => ['nombre' => 'Naranja', 'color' => 'bg-naranja', 'desde' => 31, 'hasta' => 60, 'texto' => '31 a 60 días'],
        'rojo' => ['nombre' => 'Rojo', 'color' => 'bg-danger', 'desde' => 1, 'hasta' => 30, 'texto' => '30 días o menos'],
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

    // Orden FEFO (RF-014): lotes disponibles con stock, primero el que vence antes.
    // La usan la venta y la vista previa de lotes del punto de venta
    public function scopeFefo($query)
    {
        return $query->disponibles()
            ->where('stock_actual', '>', 0)
            ->orderBy('fecha_vencimiento')
            ->orderBy('id');
    }

    // Lotes cuya fecha de vencimiento esta dentro del rango de un color del semaforo
    public function scopeSemaforo($query, $color)
    {
        $rango = self::SEMAFORO[$color];

        $query->whereDate('fecha_vencimiento', '>=', now()->addDays($rango['desde'])->toDateString());

        if ($rango['hasta']) {
            $query->whereDate('fecha_vencimiento', '<=', now()->addDays($rango['hasta'])->toDateString());
        }

        return $query;
    }

    // Filtra por el estado real: un lote activo o en cuarentena con la fecha superada cuenta como vencido
    public function scopeEstadoActual($query, $estado)
    {
        $hoy = now()->toDateString();

        if ($estado == self::ESTADO_VENCIDO) {
            return $query->where(function ($q) use ($hoy) {
                $q->where('estado', self::ESTADO_VENCIDO)
                    ->orWhere(function ($q2) use ($hoy) {
                        $q2->whereIn('estado', [self::ESTADO_ACTIVO, self::ESTADO_CUARENTENA])
                            ->whereDate('fecha_vencimiento', '<=', $hoy);
                    });
            });
        }

        if ($estado == self::ESTADO_ACTIVO || $estado == self::ESTADO_CUARENTENA) {
            return $query->where('estado', $estado)
                ->whereDate('fecha_vencimiento', '>', $hoy);
        }

        return $query->where('estado', $estado);
    }

    // Vence hoy o antes
    public function estaVencido()
    {
        return $this->fecha_vencimiento->lte(today());
    }

    // Dias que faltan para vencer. Negativo si ya vencio
    public function getDiasParaVencerAttribute()
    {
        return (int) today()->diffInDays($this->fecha_vencimiento, false);
    }

    // Color del semaforo segun los dias para vencer (verde, amarillo, naranja o rojo)
    public function getSemaforoAttribute()
    {
        $dias = $this->dias_para_vencer;

        if ($dias > 90) {
            return 'verde';
        }

        if ($dias > 60) {
            return 'amarillo';
        }

        if ($dias > 30) {
            return 'naranja';
        }

        return 'rojo';
    }

    // Estado que se muestra: si la fecha ya paso se ve como vencido aunque el comando diario no haya corrido
    public function getEstadoActualAttribute()
    {
        if (in_array($this->estado, [self::ESTADO_ACTIVO, self::ESTADO_CUARENTENA]) && $this->estaVencido()) {
            return self::ESTADO_VENCIDO;
        }

        return $this->estado;
    }

    public function getNombreEstadoAttribute()
    {
        return self::ESTADOS[$this->estado_actual] ?? $this->estado_actual;
    }

    public function getColorEstadoAttribute()
    {
        return self::COLORES_ESTADO[$this->estado_actual] ?? 'bg-secondary';
    }
}

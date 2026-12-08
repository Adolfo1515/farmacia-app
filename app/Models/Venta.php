<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Venta extends Model
{
    protected $table = 'ventas';

    const ESTADO_PAGADA = 'pagada';
    const ESTADO_ANULADA = 'anulada';

    // Nombres que se muestran en pantalla
    const ESTADOS = [
        'pagada' => 'Pagada',
        'anulada' => 'Anulada',
    ];

    const PAGO_EFECTIVO = 'efectivo';

    // Medios de pago (RF-017)
    const MEDIOS_PAGO = [
        'efectivo' => 'Efectivo',
        'debito' => 'Débito',
        'credito' => 'Crédito',
        'transferencia' => 'Transferencia',
    ];

    // Los precios de venta llevan IVA incluido
    const IVA = 0.19;

    protected $fillable = [
        'folio',
        'user_id',
        'cliente_id',
        'cierre_caja_id',
        'fecha',
        'neto',
        'iva',
        'total',
        'medio_pago',
        'monto_recibido',
        'vuelto',
        'estado',
        'motivo_anulacion',
    ];

    protected $casts = [
        'folio' => 'integer',
        'fecha' => 'datetime',
        'neto' => 'decimal:2',
        'iva' => 'decimal:2',
        'total' => 'decimal:2',
        'monto_recibido' => 'decimal:2',
        'vuelto' => 'decimal:2',
    ];

    //Relacion uno a muchos inversa
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    //Relacion uno a muchos inversa
    public function cliente()
    {
        return $this->belongsTo(Cliente::class);
    }

    //Relacion uno a muchos inversa
    public function cierreCaja()
    {
        return $this->belongsTo(CierreCaja::class);
    }

    //Relacion uno a muchos
    public function detalles()
    {
        return $this->hasMany(VentaDetalle::class);
    }

    //Relacion uno a muchos
    public function movimientos()
    {
        return $this->hasMany(Movimiento::class);
    }

    // Siguiente folio correlativo. Se llama dentro de la transaccion: bloquea la ultima venta
    public static function siguienteFolio()
    {
        $ultima = self::orderBy('folio', 'desc')
            ->lockForUpdate()
            ->first();

        return $ultima ? $ultima->folio + 1 : 1;
    }

    // Ventas pagadas del usuario que aun no tienen cierre de caja (RF-022)
    public function scopePendientesDeCierre($query, $userId)
    {
        return $query->where('user_id', $userId)
            ->where('estado', self::ESTADO_PAGADA)
            ->whereNull('cierre_caja_id');
    }

    public function estaAnulada()
    {
        return $this->estado == self::ESTADO_ANULADA;
    }

    public function getNombreMedioPagoAttribute()
    {
        return self::MEDIOS_PAGO[$this->medio_pago] ?? $this->medio_pago;
    }

    public function getNombreEstadoAttribute()
    {
        return self::ESTADOS[$this->estado] ?? $this->estado;
    }

    public function getColorEstadoAttribute()
    {
        return $this->estaAnulada() ? 'bg-danger' : 'bg-success';
    }
}

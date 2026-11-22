<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Compra extends Model
{
    protected $table = 'compras';

    const ESTADO_PENDIENTE = 'pendiente';
    const ESTADO_RECIBIDA = 'recibida';
    const ESTADO_ANULADA = 'anulada';

    // Nombres que se muestran en pantalla
    const ESTADOS = [
        'pendiente' => 'Pendiente',
        'recibida' => 'Recibida',
        'anulada' => 'Anulada',
    ];

    // Color del badge de cada estado
    const COLORES_ESTADO = [
        'pendiente' => 'bg-warning',
        'recibida' => 'bg-success',
        'anulada' => 'bg-secondary',
    ];

    // Documento con que llega la mercaderia
    const DOCUMENTOS = [
        'factura' => 'Factura',
        'guia' => 'Guía de despacho',
    ];

    protected $fillable = [
        'proveedor_id',
        'user_id',
        'fecha',
        'total',
        'estado',
        'tipo_documento',
        'numero_documento',
        'fecha_recepcion',
        'observacion',
    ];

    protected $casts = [
        'fecha' => 'date',
        'fecha_recepcion' => 'date',
        'total' => 'decimal:2',
    ];

    //Relacion uno a muchos inversa
    public function proveedor()
    {
        return $this->belongsTo(Proveedor::class);
    }

    //Relacion uno a muchos inversa
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    //Relacion uno a muchos
    public function detalles()
    {
        return $this->hasMany(CompraDetalle::class);
    }

    //Relacion uno a muchos
    public function lotes()
    {
        return $this->hasMany(Lote::class);
    }

    // Numero de la orden para mostrar: OC-000015
    public function getNumeroAttribute()
    {
        return 'OC-' . str_pad($this->id, 6, '0', STR_PAD_LEFT);
    }

    public function getNombreEstadoAttribute()
    {
        return self::ESTADOS[$this->estado] ?? $this->estado;
    }

    public function getColorEstadoAttribute()
    {
        return self::COLORES_ESTADO[$this->estado] ?? 'bg-secondary';
    }

    public function getNombreDocumentoAttribute()
    {
        return self::DOCUMENTOS[$this->tipo_documento] ?? $this->tipo_documento;
    }

    // Solo se edita, anula o recepciona mientras esta pendiente
    public function esPendiente()
    {
        return $this->estado == self::ESTADO_PENDIENTE;
    }
}

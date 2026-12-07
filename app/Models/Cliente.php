<?php

namespace App\Models;

use App\Rules\Rut;
use Illuminate\Database\Eloquent\Model;

class Cliente extends Model
{
    protected $table = 'clientes';

    protected $fillable = [
        'rut',
        'nombre',
        'telefono',
        'email',
        'estado',
    ];

    protected $casts = [
        'estado' => 'boolean',
    ];

    // Solo los activos, para elegir en nuevas ventas
    public function scopeActivos($query)
    {
        return $query->where('estado', true);
    }

    // RUT con puntos para listados y selectores
    public function getRutFormateadoAttribute()
    {
        return Rut::formatear($this->rut);
    }
}

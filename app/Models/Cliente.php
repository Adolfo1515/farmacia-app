<?php

namespace App\Models;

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
}

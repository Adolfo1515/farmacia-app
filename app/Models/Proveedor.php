<?php

namespace App\Models;

use App\Rules\Rut;
use Illuminate\Database\Eloquent\Model;

class Proveedor extends Model
{
    protected $table = 'proveedores';

    const TIPO_LABORATORIO = 'laboratorio';
    const TIPO_DROGUERIA = 'drogueria';

    // Nombres que se muestran en pantalla
    const TIPOS = [
        'laboratorio' => 'Laboratorio',
        'drogueria' => 'Droguería',
    ];

    protected $fillable = [
        'rut',
        'razon_social',
        'tipo',
        'contacto',
        'telefono',
        'email',
        'direccion',
        'estado',
    ];

    protected $casts = [
        'estado' => 'boolean',
    ];

    //Relacion uno a muchos
    public function compras()
    {
        return $this->hasMany(Compra::class);
    }

    // Solo los activos, para elegir en nuevas compras
    public function scopeActivos($query)
    {
        return $query->where('estado', true);
    }

    public function getNombreTipoAttribute()
    {
        return self::TIPOS[$this->tipo] ?? $this->tipo;
    }

    // RUT con puntos para listados y selectores
    public function getRutFormateadoAttribute()
    {
        return Rut::formatear($this->rut);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Producto extends Model
{
    protected $table = 'productos';

    const CONDICION_DIRECTA = 'directa';
    const CONDICION_RECETA = 'receta';
    const CONDICION_RECETA_RETENIDA = 'receta_retenida';

    // Nombres que se muestran en pantalla
    const CONDICIONES = [
        'directa' => 'Venta directa',
        'receta' => 'Receta médica',
        'receta_retenida' => 'Receta retenida',
    ];

    // Color del badge de cada condicion
    const COLORES_CONDICION = [
        'directa' => 'bg-success',
        'receta' => 'bg-warning',
        'receta_retenida' => 'bg-danger',
    ];

    const FORMAS = [
        'Comprimido',
        'Comprimido recubierto',
        'Cápsula',
        'Jarabe',
        'Suspensión',
        'Gotas',
        'Solución inyectable',
        'Crema',
        'Ungüento',
        'Gel',
        'Sobre',
        'Inhalador',
        'Óvulo',
        'Supositorio',
    ];

    protected $fillable = [
        'categoria_id',
        'laboratorio_id',
        'codigo',
        'codigo_barra',
        'nombre',
        'principio_activo',
        'concentracion',
        'forma_farmaceutica',
        'condicion_venta',
        'costo_neto',
        'precio_venta',
        'stock_minimo',
        'estado',
    ];

    protected $casts = [
        'costo_neto' => 'decimal:2',
        'precio_venta' => 'decimal:2',
        'stock_minimo' => 'integer',
        'estado' => 'boolean',
    ];

    //Relacion uno a muchos inversa
    public function categoria()
    {
        return $this->belongsTo(Categoria::class);
    }

    //Relacion uno a muchos inversa
    public function laboratorio()
    {
        return $this->belongsTo(Laboratorio::class);
    }

    // Solo los activos
    public function scopeActivos($query)
    {
        return $query->where('estado', true);
    }

    public function getNombreCondicionAttribute()
    {
        return self::CONDICIONES[$this->condicion_venta] ?? $this->condicion_venta;
    }

    public function getColorCondicionAttribute()
    {
        return self::COLORES_CONDICION[$this->condicion_venta] ?? 'bg-secondary';
    }

    // Stock disponible. Por ahora 0: se calculara desde los lotes con App\Support\Inventario
    public function getStockDisponibleAttribute()
    {
        return 0;
    }
}

<?php

namespace App\Models;

use App\Support\Inventario;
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

    //Relacion uno a muchos
    public function lotes()
    {
        return $this->hasMany(Lote::class);
    }

    // Solo los activos
    public function scopeActivos($query)
    {
        return $query->where('estado', true);
    }

    // Agrega la columna stock_disponible (lotes activos y sin vencer) en la misma consulta del listado
    public function scopeConStock($query)
    {
        return $query->withSum(['lotes as stock_disponible' => function ($q) {
            $q->disponibles();
        }], 'stock_actual');
    }

    /**
     * Medicamentos activos con stock disponible igual o bajo su minimo (RF-012).
     * Tambien se suman las unidades en cuarentena y vencidas para explicar el stock bajo.
     * La usan el panel y el reporte de stock critico.
     */
    public static function stockCritico()
    {
        return self::activos()
            ->conStock()
            ->withSum(['lotes as stock_cuarentena' => function ($q) {
                $q->estadoActual(Lote::ESTADO_CUARENTENA);
            }], 'stock_actual')
            ->withSum(['lotes as stock_vencido' => function ($q) {
                $q->estadoActual(Lote::ESTADO_VENCIDO);
            }], 'stock_actual')
            ->with('laboratorio')
            ->orderBy('nombre')
            ->get()
            ->filter(function ($producto) {
                return $producto->stock_disponible <= $producto->stock_minimo;
            });
    }

    public function getNombreCondicionAttribute()
    {
        return self::CONDICIONES[$this->condicion_venta] ?? $this->condicion_venta;
    }

    public function getColorCondicionAttribute()
    {
        return self::COLORES_CONDICION[$this->condicion_venta] ?? 'bg-secondary';
    }

    // Nombre con la concentracion. Si el nombre comercial ya la trae no se repite
    public function getNombreCompletoAttribute()
    {
        if ($this->concentracion == '' || mb_stripos($this->nombre, $this->concentracion) !== false) {
            return $this->nombre;
        }

        return $this->nombre . ' ' . $this->concentracion;
    }

    // Precio de venta sin IVA. Es el tope del costo neto en compras y recepciones (RF-009)
    public function getPrecioNetoAttribute()
    {
        return (int) round($this->precio_venta / (1 + Venta::IVA));
    }

    // Stock disponible. Si la consulta uso conStock() se toma esa columna; si no, se calcula
    public function getStockDisponibleAttribute($valor)
    {
        if (array_key_exists('stock_disponible', $this->attributes)) {
            return (int) $valor;
        }

        return Inventario::stockDisponible($this->id);
    }
}

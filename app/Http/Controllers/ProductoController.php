<?php

namespace App\Http\Controllers;

use App\Models\Categoria;
use App\Models\Laboratorio;
use App\Models\Producto;
use Illuminate\Http\Request;

class ProductoController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $buscar = trim((string) $request->input('buscar'));

        // Un solo campo de busqueda para todos los criterios (RF-007)
        $productos = Producto::with('categoria', 'laboratorio')
            ->conStock()
            ->when($buscar, function ($query) use ($buscar) {
                $this->filtrarBusqueda($query, $buscar);
            })
            ->orderBy('id', 'desc')
            ->paginate(10)
            ->withQueryString();

        return view('productos.index', compact('productos', 'buscar'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        // Solo familias y laboratorios activos (RF-005)
        $categorias = Categoria::activos()->orderBy('nombre')->get();
        $laboratorios = Laboratorio::activos()->orderBy('nombre')->get();
        $condiciones = Producto::CONDICIONES;
        $formas = Producto::FORMAS;

        return view('productos.create', compact('categorias', 'laboratorios', 'condiciones', 'formas'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $this->limpiarDatos($request);

        $categorias = Categoria::activos()->pluck('id')->implode(',');
        $laboratorios = Laboratorio::activos()->pluck('id')->implode(',');

        $request->validate([
            'codigo' => 'required|max:30|unique:productos,codigo',
            'codigo_barra' => 'required|digits:13|unique:productos,codigo_barra',
            'nombre' => 'required|max:150',
            'principio_activo' => 'required|max:150',
            'concentracion' => 'nullable|max:50',
            'forma_farmaceutica' => 'nullable|max:50',
            'categoria_id' => 'required|in:' . $categorias,
            'laboratorio_id' => 'required|in:' . $laboratorios,
            'condicion_venta' => 'required|in:directa,receta,receta_retenida',
            'costo_neto' => 'required|integer|min:0|max:9999999',
            'precio_venta' => 'required|integer|min:1|max:9999999|gte:costo_neto',
            'stock_minimo' => 'required|integer|min:0|max:100000',
        ], [
            'precio_venta.gte' => 'El precio de venta no puede ser menor que el costo neto.',
            'codigo.unique' => 'Ya existe un medicamento con este SKU.',
            'codigo_barra.unique' => 'Ya existe un medicamento con este código de barras.',
        ]);

        Producto::create([
            'codigo' => $request->codigo,
            'codigo_barra' => $request->codigo_barra,
            'nombre' => $request->nombre,
            'principio_activo' => $request->principio_activo,
            'concentracion' => $request->concentracion,
            'forma_farmaceutica' => $request->forma_farmaceutica,
            'categoria_id' => $request->categoria_id,
            'laboratorio_id' => $request->laboratorio_id,
            'condicion_venta' => $request->condicion_venta,
            'costo_neto' => $request->costo_neto,
            'precio_venta' => $request->precio_venta,
            'stock_minimo' => $request->stock_minimo,
            'estado' => true,
        ]);

        return redirect()->route('productos.index')
            ->with('success', 'Medicamento creado correctamente.');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Producto $producto)
    {
        // Activas, mas la que ya tiene el medicamento aunque se haya desactivado
        $categorias = Categoria::activos()
            ->orWhere('id', $producto->categoria_id)
            ->orderBy('nombre')
            ->get();

        $laboratorios = Laboratorio::activos()
            ->orWhere('id', $producto->laboratorio_id)
            ->orderBy('nombre')
            ->get();

        $condiciones = Producto::CONDICIONES;
        $formas = Producto::FORMAS;

        return view('productos.edit', compact('producto', 'categorias', 'laboratorios', 'condiciones', 'formas'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Producto $producto)
    {
        $this->limpiarDatos($request);

        $categorias = Categoria::activos()
            ->orWhere('id', $producto->categoria_id)
            ->pluck('id')
            ->implode(',');

        $laboratorios = Laboratorio::activos()
            ->orWhere('id', $producto->laboratorio_id)
            ->pluck('id')
            ->implode(',');

        $request->validate([
            'codigo' => 'required|max:30|unique:productos,codigo,' . $producto->id,
            'codigo_barra' => 'required|digits:13|unique:productos,codigo_barra,' . $producto->id,
            'nombre' => 'required|max:150',
            'principio_activo' => 'required|max:150',
            'concentracion' => 'nullable|max:50',
            'forma_farmaceutica' => 'nullable|max:50',
            'categoria_id' => 'required|in:' . $categorias,
            'laboratorio_id' => 'required|in:' . $laboratorios,
            'condicion_venta' => 'required|in:directa,receta,receta_retenida',
            'costo_neto' => 'required|integer|min:0|max:9999999',
            'precio_venta' => 'required|integer|min:1|max:9999999|gte:costo_neto',
            'stock_minimo' => 'required|integer|min:0|max:100000',
        ], [
            'precio_venta.gte' => 'El precio de venta no puede ser menor que el costo neto.',
            'codigo.unique' => 'Ya existe un medicamento con este SKU.',
            'codigo_barra.unique' => 'Ya existe un medicamento con este código de barras.',
        ]);

        $producto->update([
            'codigo' => $request->codigo,
            'codigo_barra' => $request->codigo_barra,
            'nombre' => $request->nombre,
            'principio_activo' => $request->principio_activo,
            'concentracion' => $request->concentracion,
            'forma_farmaceutica' => $request->forma_farmaceutica,
            'categoria_id' => $request->categoria_id,
            'laboratorio_id' => $request->laboratorio_id,
            'condicion_venta' => $request->condicion_venta,
            'costo_neto' => $request->costo_neto,
            'precio_venta' => $request->precio_venta,
            'stock_minimo' => $request->stock_minimo,
        ]);

        return redirect()->route('productos.index')
            ->with('success', 'Medicamento actualizado correctamente.');
    }

    /**
     * Activa o desactiva el medicamento. Se conserva su historial y deja de mostrarse como disponible.
     */
    public function estado(Producto $producto)
    {
        $producto->estado = !$producto->estado;
        $producto->save();

        $texto = $producto->estado ? 'activado' : 'desactivado';

        return redirect()->route('productos.index')
            ->with('success', 'Medicamento ' . $texto . ' correctamente.');
    }

    /**
     * Buscador con el mismo criterio del catalogo (RF-007).
     * Ademas de las coincidencias, lista los bioequivalentes (mismo principio activo).
     */
    public function buscar(Request $request)
    {
        $buscar = trim((string) $request->input('buscar'));
        $productos = collect();
        $encontrados = [];

        if ($buscar != '') {
            $coincidencias = Producto::activos()
                ->where(function ($q) use ($buscar) {
                    $this->filtrarBusqueda($q, $buscar);
                })
                ->get(['id', 'principio_activo']);

            $encontrados = $coincidencias->pluck('id')->all();
            $principios = $coincidencias->pluck('principio_activo')->unique()->all();

            $productos = Producto::activos()
                ->with('laboratorio')
                ->conStock()
                ->whereIn('principio_activo', $principios)
                ->orderBy('principio_activo')
                ->orderBy('nombre')
                ->get();
        }

        return view('productos.buscar', compact('productos', 'encontrados', 'buscar'));
    }

    /**
     * Busca el texto en nombre, principio activo, SKU, codigo de barras, laboratorio,
     * familia y condicion de venta (por su nombre en pantalla).
     */
    private function filtrarBusqueda($query, $buscar)
    {
        $condiciones = [];
        foreach (Producto::CONDICIONES as $valor => $nombre) {
            if (mb_stripos($nombre, $buscar) !== false) {
                $condiciones[] = $valor;
            }
        }

        $query->where(function ($q) use ($buscar, $condiciones) {
            $q->where('nombre', 'like', "%$buscar%")
                ->orWhere('principio_activo', 'like', "%$buscar%")
                ->orWhere('codigo', 'like', "%$buscar%")
                ->orWhere('codigo_barra', 'like', "%$buscar%")
                ->orWhereHas('laboratorio', function ($l) use ($buscar) {
                    $l->where('nombre', 'like', "%$buscar%");
                })
                ->orWhereHas('categoria', function ($c) use ($buscar) {
                    $c->where('nombre', 'like', "%$buscar%");
                });

            if ($condiciones) {
                $q->orWhereIn('condicion_venta', $condiciones);
            }
        });
    }

    /**
     * Quita espacios de los campos de texto antes de validar.
     */
    private function limpiarDatos(Request $request)
    {
        $request->merge([
            'codigo' => strtoupper(trim((string) $request->codigo)),
            'codigo_barra' => str_replace(' ', '', (string) $request->codigo_barra),
            'nombre' => trim((string) $request->nombre),
            'principio_activo' => trim((string) $request->principio_activo),
            'concentracion' => trim((string) $request->concentracion) ?: null,
            'forma_farmaceutica' => trim((string) $request->forma_farmaceutica) ?: null,
        ]);
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use App\Models\Producto;
use Illuminate\Http\Request;

class VentaController extends Controller
{
    /**
     * Pantalla de venta (RF-013). El detalle se arma en pantalla con jQuery, sin recargar.
     */
    public function create()
    {
        return view('ventas.create');
    }

    /**
     * Busca un medicamento por codigo de barras o SKU exacto (lector USB) y lo devuelve en JSON.
     */
    public function producto(Request $request)
    {
        $codigo = trim((string) $request->input('codigo'));

        if ($codigo == '') {
            return response()->json(['mensaje' => 'Ingrese un código de barras.'], 422);
        }

        $producto = Producto::activos()
            ->with('laboratorio')
            ->conStock()
            ->where(function ($q) use ($codigo) {
                $q->where('codigo_barra', $codigo)
                    ->orWhere('codigo', strtoupper($codigo));
            })
            ->first();

        if (!$producto) {
            return response()->json(['mensaje' => 'No existe un medicamento activo con el código ' . $codigo . '.'], 404);
        }

        return response()->json($this->datosProducto($producto));
    }

    /**
     * Busqueda por nombre comercial o principio activo para el Select2 de la pantalla de venta.
     */
    public function productos(Request $request)
    {
        $buscar = trim((string) $request->input('q'));
        $resultados = [];

        if (mb_strlen($buscar) >= 2) {
            $productos = Producto::activos()
                ->with('laboratorio')
                ->conStock()
                ->where(function ($q) use ($buscar) {
                    $q->where('nombre', 'like', "%$buscar%")
                        ->orWhere('principio_activo', 'like', "%$buscar%");
                })
                ->orderBy('nombre')
                ->limit(20)
                ->get();

            foreach ($productos as $producto) {
                $datos = $this->datosProducto($producto);
                // El nombre comercial ya trae la concentracion; el laboratorio distingue los bioequivalentes
                $datos['text'] = $producto->nombre . ' - ' . $producto->laboratorio->nombre
                    . ' (' . $producto->principio_activo . ') - Stock: ' . $datos['stock'];

                $resultados[] = $datos;
            }
        }

        return response()->json(['results' => $resultados]);
    }

    /**
     * Busqueda de clientes activos por RUT o nombre para el Select2 de la pantalla de venta.
     */
    public function clientes(Request $request)
    {
        $buscar = trim((string) $request->input('q'));

        // El RUT se guarda sin puntos y con la K en mayuscula
        $buscarRut = strtoupper(str_replace('.', '', $buscar));

        $clientes = Cliente::activos()
            ->when($buscar, function ($query) use ($buscar, $buscarRut) {
                $query->where(function ($q) use ($buscar, $buscarRut) {
                    $q->where('nombre', 'like', "%$buscar%")
                        ->orWhere('rut', 'like', "%$buscarRut%");
                });
            })
            ->orderBy('nombre')
            ->limit(20)
            ->get(['id', 'rut', 'nombre']);

        $resultados = [];

        foreach ($clientes as $cliente) {
            $resultados[] = [
                'id' => $cliente->id,
                'text' => $cliente->rut . ' - ' . $cliente->nombre,
            ];
        }

        return response()->json(['results' => $resultados]);
    }

    /**
     * Datos del medicamento que necesita el detalle de la venta.
     */
    private function datosProducto($producto)
    {
        return [
            'id' => $producto->id,
            'codigo_barra' => $producto->codigo_barra,
            'nombre' => $producto->nombre,
            'concentracion' => $producto->concentracion,
            'principio_activo' => $producto->principio_activo,
            'laboratorio' => $producto->laboratorio->nombre,
            'condicion' => $producto->condicion_venta,
            'nombre_condicion' => $producto->nombre_condicion,
            'color_condicion' => $producto->color_condicion,
            'precio' => (int) $producto->precio_venta,
            'stock' => $producto->stock_disponible,
        ];
    }
}

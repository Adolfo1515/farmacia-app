<?php

namespace App\Http\Controllers;

use App\Models\Bitacora;
use App\Models\Lote;
use App\Models\Producto;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class PanelController extends Controller
{
    /**
     * Panel principal. Muestra accesos segun el rol del usuario.
     */
    public function index()
    {
        $usuario = Auth::user();

        $totalUsuarios = 0;
        $usuariosActivos = 0;
        $ultimosEventos = collect();

        $verInventario = $usuario->tieneRol([User::ROL_ADMIN, User::ROL_BODEGA]);
        $semaforo = Lote::SEMAFORO;
        $lotesPorColor = [];
        $lotesVencidos = 0;
        $lotesCuarentena = 0;
        $stockCritico = collect();
        $lotesEnCuarentena = collect();

        // Resumen solo para el administrador
        if ($usuario->esAdmin()) {
            $totalUsuarios = User::count();
            $usuariosActivos = User::where('estado', true)->count();

            $ultimosEventos = Bitacora::with('user')
                ->orderBy('id', 'desc')
                ->limit(5)
                ->get();
        }

        // Semaforo y stock critico para administrador y bodeguero (RF-010, RF-012)
        if ($verInventario) {
            // Cantidad de lotes disponibles con stock en cada color
            foreach ($semaforo as $color => $item) {
                $lotesPorColor[$color] = Lote::disponibles()
                    ->where('stock_actual', '>', 0)
                    ->semaforo($color)
                    ->count();
            }

            $lotesVencidos = Lote::estadoActual(Lote::ESTADO_VENCIDO)->where('stock_actual', '>', 0)->count();
            $lotesCuarentena = Lote::estadoActual(Lote::ESTADO_CUARENTENA)->count();

            // Lotes en cuarentena con su medicamento, para saber cuales son
            $lotesEnCuarentena = Lote::estadoActual(Lote::ESTADO_CUARENTENA)
                ->with('producto')
                ->orderBy('fecha_vencimiento')
                ->get();

            // Medicamentos activos con stock disponible igual o bajo su minimo.
            // Tambien se suman las unidades en cuarentena y vencidas para explicar el stock bajo
            $stockCritico = Producto::activos()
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

        return view('panel.index', compact(
            'usuario',
            'totalUsuarios',
            'usuariosActivos',
            'ultimosEventos',
            'verInventario',
            'semaforo',
            'lotesPorColor',
            'lotesVencidos',
            'lotesCuarentena',
            'stockCritico',
            'lotesEnCuarentena'
        ));
    }
}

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

            // Medicamentos con stock disponible igual o bajo su minimo
            $stockCritico = Producto::stockCritico();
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

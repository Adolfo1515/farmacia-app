<?php

namespace App\Http\Controllers;

use App\Models\Bitacora;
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

        // Resumen solo para el administrador
        if ($usuario->esAdmin()) {
            $totalUsuarios = User::count();
            $usuariosActivos = User::where('estado', true)->count();

            $ultimosEventos = Bitacora::with('user')
                ->orderBy('id', 'desc')
                ->limit(5)
                ->get();
        }

        return view('panel.index', compact('usuario', 'totalUsuarios', 'usuariosActivos', 'ultimosEventos'));
    }
}

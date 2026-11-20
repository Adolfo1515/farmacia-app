<?php

namespace App\Http\Controllers;

use App\Models\Bitacora;
use App\Models\User;
use Illuminate\Http\Request;

class BitacoraController extends Controller
{
    /**
     * Listado de solo lectura. La bitacora no se edita ni se elimina.
     */
    public function index(Request $request)
    {
        $desde = $request->input('desde');
        $hasta = $request->input('hasta');
        $userId = $request->input('user_id');
        $accion = $request->input('accion');

        $registros = Bitacora::with('user')
            ->when($desde, function ($query) use ($desde) {
                $query->whereDate('created_at', '>=', $desde);
            })
            ->when($hasta, function ($query) use ($hasta) {
                $query->whereDate('created_at', '<=', $hasta);
            })
            ->when($userId, function ($query) use ($userId) {
                $query->where('user_id', $userId);
            })
            ->when($accion, function ($query) use ($accion) {
                $query->where('accion', $accion);
            })
            ->orderBy('id', 'desc')
            ->paginate(20)
            ->withQueryString();

        $usuarios = User::orderBy('name')->get(['id', 'name']);
        $acciones = Bitacora::ACCIONES;

        return view('bitacora.index', compact('registros', 'usuarios', 'acciones', 'desde', 'hasta', 'userId', 'accion'));
    }
}

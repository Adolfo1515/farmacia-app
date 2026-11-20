<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class VerificarRol
{
    /**
     * Uso: ->middleware('rol')                 cualquier usuario activo
     *      ->middleware('rol:admin')           solo administrador
     *      ->middleware('rol:admin,bodega')    administrador o bodeguero
     */
    public function handle(Request $request, Closure $next, ...$roles)
    {
        $usuario = Auth::user();

        if (!$usuario) {
            return redirect()->route('login');
        }

        // Si el usuario fue desactivado mientras tenia la sesion abierta, se le saca
        if (!$usuario->estado) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')
                ->with('error', 'Su usuario está desactivado. Consulte con el administrador.');
        }

        if (count($roles) > 0 && !in_array($usuario->rol, $roles)) {
            abort(403, 'No tiene permiso para acceder a esta sección.');
        }

        return $next($request);
    }
}

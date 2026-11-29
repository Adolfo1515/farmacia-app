<?php

namespace App\Http\Controllers;

use App\Models\Bitacora;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LoginController extends Controller
{
    /**
     * Muestra el formulario de inicio de sesion.
     */
    public function index()
    {
        return view('auth.login');
    }

    /**
     * Valida las credenciales e inicia la sesion.
     */
    public function store(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $email = strtolower(trim($request->email));
        $usuario = User::where('email', $email)->first();

        // Usuario desactivado: no puede entrar aunque la clave sea correcta
        if ($usuario && !$usuario->estado) {
            Bitacora::registrar('login_fallido', 'Usuario desactivado: ' . $email, $usuario->id);

            return back()
                ->withErrors(['email' => 'Su usuario está desactivado. Consulte con el administrador.'])
                ->onlyInput('email');
        }

        // Sin "recordarme": la sesion debe expirar por inactividad (RF-001)
        if (!Auth::attempt(['email' => $email, 'password' => $request->password, 'estado' => 1])) {
            Bitacora::registrar('login_fallido', 'Correo: ' . $email, $usuario?->id);

            return back()
                ->withErrors(['email' => 'El correo o la contraseña son incorrectos.'])
                ->onlyInput('email');
        }

        $request->session()->regenerate();

        Bitacora::registrar('login', 'Ingreso al sistema');

        // El vendedor entra directo a la pantalla de venta
        if (Auth::user()->rol == User::ROL_VENDEDOR) {
            return redirect()->intended(route('ventas.create'));
        }

        return redirect()->intended(route('panel'));
    }

    /**
     * Cierra la sesion.
     */
    public function destroy(Request $request)
    {
        Bitacora::registrar('logout', 'Salida del sistema');

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}

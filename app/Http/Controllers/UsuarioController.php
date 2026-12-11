<?php

namespace App\Http\Controllers;

use App\Models\Bitacora;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class UsuarioController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $buscar = trim((string) $request->input('buscar'));

        $usuarios = User::orderBy('id', 'desc')
            ->when($buscar, function ($query) use ($buscar) {
                $query->where(function ($q) use ($buscar) {
                    $q->where('name', 'like', "%$buscar%")
                        ->orWhere('email', 'like', "%$buscar%");
                });
            })
            ->paginate(10)
            ->withQueryString();

        return view('usuarios.index', compact('usuarios', 'buscar'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $roles = User::ROLES;

        return view('usuarios.create', compact('roles'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->merge([
            'email' => strtolower(trim((string) $request->email)),
        ]);

        $request->validate([
            'name' => 'required|max:100|regex:/^[\pL\s\'.-]+$/u',
            'email' => 'required|email|max:100|unique:users,email',
            'rol' => 'required|in:admin,vendedor,bodega',
            'password' => 'required|min:8|confirmed',
        ], [
            'name.regex' => 'El nombre solo puede contener letras, espacios, apóstrofo, guion y punto.',
            'email.unique' => 'Ya existe un usuario con este correo.',
        ]);

        $usuario = User::create([
            'name' => trim($request->name),
            'email' => $request->email,
            'rol' => $request->rol,
            'password' => $request->password,
            'estado' => true,
        ]);

        Bitacora::registrar('usuario_creado', 'Usuario ' . $usuario->email . ' con rol ' . $usuario->nombre_rol);

        return redirect()->route('usuarios.index')
            ->with('success', 'Usuario creado correctamente.');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(User $usuario)
    {
        $roles = User::ROLES;

        return view('usuarios.edit', compact('usuario', 'roles'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, User $usuario)
    {
        $request->merge([
            'email' => strtolower(trim((string) $request->email)),
        ]);

        $request->validate([
            'name' => 'required|max:100|regex:/^[\pL\s\'.-]+$/u',
            'email' => 'required|email|max:100|unique:users,email,' . $usuario->id,
            'rol' => 'required|in:admin,vendedor,bodega',
            'password' => 'nullable|min:8|confirmed',
        ], [
            'name.regex' => 'El nombre solo puede contener letras, espacios, apóstrofo, guion y punto.',
            'email.unique' => 'Ya existe un usuario con este correo.',
        ]);

        // El administrador no puede quitarse a si mismo el rol de administrador
        if ($usuario->id == Auth::id() && $request->rol != User::ROL_ADMIN) {
            return back()
                ->withInput()
                ->with('error', 'No puede quitarse a sí mismo el rol de administrador.');
        }

        $rolAnterior = $usuario->nombre_rol;

        $usuario->name = trim($request->name);
        $usuario->email = $request->email;
        $usuario->rol = $request->rol;

        if ($request->filled('password')) {
            $usuario->password = $request->password;
        }

        $cambioRol = $usuario->isDirty('rol');
        $cambioDatos = $usuario->isDirty(['name', 'email', 'password']);

        $usuario->save();

        if ($cambioDatos) {
            Bitacora::registrar('usuario_editado', 'Usuario ' . $usuario->email);
        }

        if ($cambioRol) {
            Bitacora::registrar('cambio_rol', 'Usuario ' . $usuario->email . ': ' . $rolAnterior . ' a ' . $usuario->nombre_rol);
        }

        return redirect()->route('usuarios.index')
            ->with('success', 'Usuario actualizado correctamente.');
    }

    /**
     * Activa o desactiva el usuario. No se elimina para conservar su historial.
     */
    public function estado(User $usuario)
    {
        if ($usuario->id == Auth::id()) {
            return redirect()->route('usuarios.index')
                ->with('error', 'No puede desactivar su propio usuario.');
        }

        $usuario->estado = !$usuario->estado;
        $usuario->save();

        $texto = $usuario->estado ? 'activado' : 'desactivado';

        Bitacora::registrar('usuario_estado', 'Usuario ' . $usuario->email . ' ' . $texto);

        return redirect()->route('usuarios.index')
            ->with('success', 'Usuario ' . $texto . ' correctamente.');
    }
}

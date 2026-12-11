<?php

namespace App\Http\Controllers;

use App\Models\Proveedor;
use App\Rules\Rut;
use App\Rules\Telefono;
use Illuminate\Http\Request;

class ProveedorController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $buscar = trim((string) $request->input('buscar'));

        // El RUT se guarda sin puntos
        $buscarRut = str_replace('.', '', $buscar);

        $proveedores = Proveedor::orderBy('id', 'desc')
            ->when($buscar, function ($query) use ($buscar, $buscarRut) {
                $query->where(function ($q) use ($buscar, $buscarRut) {
                    $q->where('razon_social', 'like', "%$buscar%")
                        ->orWhere('rut', 'like', "%$buscarRut%");
                });
            })
            ->paginate(10)
            ->withQueryString();

        return view('proveedores.index', compact('proveedores', 'buscar'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $tipos = Proveedor::TIPOS;

        return view('proveedores.create', compact('tipos'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->merge([
            'rut' => Rut::normalizar($request->rut),
            'email' => strtolower(trim((string) $request->email)),
            'telefono' => Telefono::normalizar($request->telefono),
        ]);

        $request->validate([
            'rut' => ['required', 'max:12', new Rut, 'unique:proveedores,rut'],
            'razon_social' => 'required|max:150',
            'tipo' => 'required|in:laboratorio,drogueria',
            'contacto' => 'nullable|max:100|regex:/^[\pL\s\'.-]+$/u',
            'telefono' => ['nullable', 'max:20', new Telefono],
            'email' => 'nullable|email|max:100',
            'direccion' => 'nullable|max:255',
        ], [
            'contacto.regex' => 'El contacto solo puede contener letras, espacios, apóstrofo, guion y punto.',
            'rut.unique' => 'Ya existe un proveedor con este RUT.',
        ]);

        Proveedor::create([
            'rut' => $request->rut,
            'razon_social' => trim($request->razon_social),
            'tipo' => $request->tipo,
            'contacto' => $request->contacto,
            'telefono' => $request->telefono,
            'email' => $request->email ?: null,
            'direccion' => $request->direccion,
            'estado' => true,
        ]);

        return redirect()->route('proveedores.index')
            ->with('success', 'Proveedor creado correctamente.');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Proveedor $proveedor)
    {
        $tipos = Proveedor::TIPOS;

        return view('proveedores.edit', compact('proveedor', 'tipos'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Proveedor $proveedor)
    {
        $request->merge([
            'rut' => Rut::normalizar($request->rut),
            'email' => strtolower(trim((string) $request->email)),
            'telefono' => Telefono::normalizar($request->telefono),
        ]);

        $request->validate([
            'rut' => ['required', 'max:12', new Rut, 'unique:proveedores,rut,' . $proveedor->id],
            'razon_social' => 'required|max:150',
            'tipo' => 'required|in:laboratorio,drogueria',
            'contacto' => 'nullable|max:100|regex:/^[\pL\s\'.-]+$/u',
            'telefono' => ['nullable', 'max:20', new Telefono],
            'email' => 'nullable|email|max:100',
            'direccion' => 'nullable|max:255',
        ], [
            'contacto.regex' => 'El contacto solo puede contener letras, espacios, apóstrofo, guion y punto.',
            'rut.unique' => 'Ya existe un proveedor con este RUT.',
        ]);

        $proveedor->update([
            'rut' => $request->rut,
            'razon_social' => trim($request->razon_social),
            'tipo' => $request->tipo,
            'contacto' => $request->contacto,
            'telefono' => $request->telefono,
            'email' => $request->email ?: null,
            'direccion' => $request->direccion,
        ]);

        return redirect()->route('proveedores.index')
            ->with('success', 'Proveedor actualizado correctamente.');
    }

    /**
     * Activa o desactiva el proveedor. Desactivado no se puede elegir en nuevas compras.
     */
    public function estado(Proveedor $proveedor)
    {
        $proveedor->estado = !$proveedor->estado;
        $proveedor->save();

        $texto = $proveedor->estado ? 'activado' : 'desactivado';

        return redirect()->route('proveedores.index')
            ->with('success', 'Proveedor ' . $texto . ' correctamente.');
    }
}

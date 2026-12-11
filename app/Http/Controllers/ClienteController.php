<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use App\Rules\Rut;
use App\Rules\Telefono;
use Illuminate\Http\Request;

class ClienteController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $buscar = trim((string) $request->input('buscar'));

        // El RUT se guarda sin puntos
        $buscarRut = str_replace('.', '', $buscar);

        $clientes = Cliente::orderBy('id', 'desc')
            ->when($buscar, function ($query) use ($buscar, $buscarRut) {
                $query->where(function ($q) use ($buscar, $buscarRut) {
                    $q->where('nombre', 'like', "%$buscar%")
                        ->orWhere('rut', 'like', "%$buscarRut%");
                });
            })
            ->paginate(10)
            ->withQueryString();

        return view('clientes.index', compact('clientes', 'buscar'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('clientes.create');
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
            'rut' => ['required', 'max:12', new Rut, 'unique:clientes,rut'],
            'nombre' => 'required|max:150|regex:/^[\pL\s\'.-]+$/u',
            'telefono' => ['nullable', 'max:20', new Telefono],
            'email' => 'nullable|email|max:100',
        ], [
            'nombre.regex' => 'El nombre solo puede contener letras, espacios, apóstrofo, guion y punto.',
            'rut.unique' => 'Ya existe un cliente con este RUT.',
        ]);

        Cliente::create([
            'rut' => $request->rut,
            'nombre' => trim($request->nombre),
            'telefono' => $request->telefono,
            'email' => $request->email ?: null,
            'estado' => true,
        ]);

        return redirect()->route('clientes.index')
            ->with('success', 'Cliente creado correctamente.');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Cliente $cliente)
    {
        return view('clientes.edit', compact('cliente'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Cliente $cliente)
    {
        $request->merge([
            'rut' => Rut::normalizar($request->rut),
            'email' => strtolower(trim((string) $request->email)),
            'telefono' => Telefono::normalizar($request->telefono),
        ]);

        $request->validate([
            'rut' => ['required', 'max:12', new Rut, 'unique:clientes,rut,' . $cliente->id],
            'nombre' => 'required|max:150|regex:/^[\pL\s\'.-]+$/u',
            'telefono' => ['nullable', 'max:20', new Telefono],
            'email' => 'nullable|email|max:100',
        ], [
            'nombre.regex' => 'El nombre solo puede contener letras, espacios, apóstrofo, guion y punto.',
            'rut.unique' => 'Ya existe un cliente con este RUT.',
        ]);

        $cliente->update([
            'rut' => $request->rut,
            'nombre' => trim($request->nombre),
            'telefono' => $request->telefono,
            'email' => $request->email ?: null,
        ]);

        return redirect()->route('clientes.index')
            ->with('success', 'Cliente actualizado correctamente.');
    }

    /**
     * Activa o desactiva el cliente. Desactivado no se puede elegir en nuevas ventas.
     */
    public function estado(Cliente $cliente)
    {
        $cliente->estado = !$cliente->estado;
        $cliente->save();

        $texto = $cliente->estado ? 'activado' : 'desactivado';

        return redirect()->route('clientes.index')
            ->with('success', 'Cliente ' . $texto . ' correctamente.');
    }
}

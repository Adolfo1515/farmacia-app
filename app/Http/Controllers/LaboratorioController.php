<?php

namespace App\Http\Controllers;

use App\Models\Laboratorio;
use Illuminate\Http\Request;

class LaboratorioController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $buscar = trim((string) $request->input('buscar'));

        $laboratorios = Laboratorio::orderBy('id', 'desc')
            ->when($buscar, function ($query) use ($buscar) {
                $query->where('nombre', 'like', "%$buscar%");
            })
            ->paginate(10)
            ->withQueryString();

        return view('laboratorios.index', compact('laboratorios', 'buscar'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->merge([
            'nombre' => trim((string) $request->nombre),
        ]);

        $request->validate([
            'nombre' => 'required|max:100|unique:laboratorios,nombre',
        ]);

        Laboratorio::create([
            'nombre' => $request->nombre,
            'estado' => true,
        ]);

        return redirect()->route('laboratorios.index')
            ->with('success', 'Laboratorio creado correctamente.');
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Laboratorio $laboratorio)
    {
        $request->merge([
            'nombre' => trim((string) $request->nombre),
        ]);

        $request->validate([
            'nombre' => 'required|max:100|unique:laboratorios,nombre,' . $laboratorio->id,
        ]);

        $laboratorio->update([
            'nombre' => $request->nombre,
        ]);

        return redirect()->route('laboratorios.index')
            ->with('success', 'Laboratorio actualizado correctamente.');
    }

    /**
     * Activa o desactiva el laboratorio. Los medicamentos ya asociados no cambian.
     */
    public function estado(Laboratorio $laboratorio)
    {
        $laboratorio->estado = !$laboratorio->estado;
        $laboratorio->save();

        $texto = $laboratorio->estado ? 'activado' : 'desactivado';

        return redirect()->route('laboratorios.index')
            ->with('success', 'Laboratorio ' . $texto . ' correctamente.');
    }
}

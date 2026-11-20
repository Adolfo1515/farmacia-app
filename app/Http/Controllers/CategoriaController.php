<?php

namespace App\Http\Controllers;

use App\Models\Categoria;
use Illuminate\Http\Request;

class CategoriaController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $buscar = trim((string) $request->input('buscar'));

        $categorias = Categoria::orderBy('id', 'desc')
            ->when($buscar, function ($query) use ($buscar) {
                $query->where('nombre', 'like', "%$buscar%");
            })
            ->paginate(10)
            ->withQueryString();

        return view('categorias.index', compact('categorias', 'buscar'));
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
            'nombre' => 'required|max:100|unique:categorias,nombre',
            'descripcion' => 'nullable|max:255',
        ]);

        Categoria::create([
            'nombre' => $request->nombre,
            'descripcion' => $request->descripcion,
            'estado' => true,
        ]);

        return redirect()->route('categorias.index')
            ->with('success', 'Familia terapéutica creada correctamente.');
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Categoria $categoria)
    {
        $request->merge([
            'nombre' => trim((string) $request->nombre),
        ]);

        $request->validate([
            'nombre' => 'required|max:100|unique:categorias,nombre,' . $categoria->id,
            'descripcion' => 'nullable|max:255',
        ]);

        $categoria->update([
            'nombre' => $request->nombre,
            'descripcion' => $request->descripcion,
        ]);

        return redirect()->route('categorias.index')
            ->with('success', 'Familia terapéutica actualizada correctamente.');
    }

    /**
     * Activa o desactiva la familia. Los medicamentos ya asociados no cambian.
     */
    public function estado(Categoria $categoria)
    {
        $categoria->estado = !$categoria->estado;
        $categoria->save();

        $texto = $categoria->estado ? 'activada' : 'desactivada';

        return redirect()->route('categorias.index')
            ->with('success', 'Familia terapéutica ' . $texto . ' correctamente.');
    }
}

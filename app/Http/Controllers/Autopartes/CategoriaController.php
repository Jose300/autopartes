<?php

namespace App\Http\Controllers\Autopartes;

use App\Http\Controllers\Controller;
use App\Models\Categoria;
use Illuminate\Http\Request;

class CategoriaController extends Controller
{
    public function index(\Illuminate\Http\Request $request)
    {
        $query = Categoria::withCount('repuestos');
        if ($search = $request->get('q')) {
            $query->where(function ($q) use ($search) {
                $q->where('nombre', 'like', "%{$search}%")
                  ->orWhere('descripcion', 'like', "%{$search}%");
            });
        }
        $categorias = $query->orderBy('nombre')->get();
        return view('autopartes.categorias.index', compact('categorias'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nombre' => 'required|string|max:100|unique:categorias,nombre',
            'descripcion' => 'nullable|string|max:255',
        ]);
        $data['estado'] = $request->boolean('estado', true);

        Categoria::create($data);
        return back()->with('success', 'Categoría creada correctamente.');
    }

    public function update(Request $request, Categoria $categoria)
    {
        $data = $request->validate([
            'nombre' => 'required|string|max:100|unique:categorias,nombre,' . $categoria->id,
            'descripcion' => 'nullable|string|max:255',
        ]);
        $data['estado'] = $request->boolean('estado');

        $categoria->update($data);
        return back()->with('success', 'Categoría actualizada correctamente.');
    }

    public function destroy(Categoria $categoria)
    {
        if ($categoria->repuestos()->exists()) {
            return back()->with('error', 'No se puede eliminar la categoría porque tiene repuestos asociados.');
        }
        $categoria->delete();
        return back()->with('success', 'Categoría eliminada correctamente.');
    }
}

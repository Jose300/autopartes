<?php

namespace App\Http\Controllers\Autopartes;

use App\Http\Controllers\Controller;
use App\Models\Marca;
use Illuminate\Http\Request;

class MarcaController extends Controller
{
    public function index(\Illuminate\Http\Request $request)
    {
        $query = Marca::withCount('repuestos');
        if ($search = $request->get('q')) {
            $query->where('nombre', 'like', "%{$search}%");
        }
        if ($tipo = $request->get('tipo')) {
            $query->where('tipo', $tipo);
        }
        $marcas = $query->orderBy('nombre')->get();
        return view('autopartes.marcas.index', compact('marcas'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nombre' => 'required|string|max:100|unique:marcas,nombre',
            'tipo' => 'required|in:repuesto,vehiculo,ambos',
        ]);
        $data['estado'] = $request->boolean('estado', true);

        Marca::create($data);
        return back()->with('success', 'Marca creada correctamente.');
    }

    public function update(Request $request, Marca $marca)
    {
        $data = $request->validate([
            'nombre' => 'required|string|max:100|unique:marcas,nombre,' . $marca->id,
            'tipo' => 'required|in:repuesto,vehiculo,ambos',
        ]);
        $data['estado'] = $request->boolean('estado');

        $marca->update($data);
        return back()->with('success', 'Marca actualizada correctamente.');
    }

    public function destroy(Marca $marca)
    {
        if ($marca->repuestos()->exists()) {
            return back()->with('error', 'No se puede eliminar la marca porque tiene repuestos asociados.');
        }
        $marca->delete();
        return back()->with('success', 'Marca eliminada correctamente.');
    }
}

<?php

namespace App\Http\Controllers\Autopartes;

use App\Http\Controllers\Controller;
use App\Models\Proveedor;
use Illuminate\Http\Request;

class ProveedorController extends Controller
{
    public function index(Request $request)
    {
        $query = Proveedor::query();
        if ($search = $request->get('q')) {
            $query->where('nombre', 'like', "%{$search}%")
                  ->orWhere('documento', 'like', "%{$search}%");
        }
        $proveedores = $query->orderBy('nombre')->get();
        return view('autopartes.proveedores.index', compact('proveedores'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'documento' => 'required|string|max:30|unique:proveedores,documento',
            'nombre' => 'required|string|max:150',
            'telefono' => 'nullable|string|max:30',
            'email' => 'nullable|email|max:120',
            'direccion' => 'nullable|string|max:255',
        ]);
        $data['estado'] = $request->boolean('estado', true);

        Proveedor::create($data);
        return back()->with('success', 'Proveedor registrado correctamente.');
    }

    public function update(Request $request, Proveedor $proveedore)
    {
        $data = $request->validate([
            'documento' => 'required|string|max:30|unique:proveedores,documento,' . $proveedore->id,
            'nombre' => 'required|string|max:150',
            'telefono' => 'nullable|string|max:30',
            'email' => 'nullable|email|max:120',
            'direccion' => 'nullable|string|max:255',
        ]);
        $data['estado'] = $request->boolean('estado');

        $proveedore->update($data);
        return back()->with('success', 'Proveedor actualizado correctamente.');
    }

    public function destroy(Proveedor $proveedore)
    {
        if ($proveedore->compras()->exists()) {
            return back()->with('error', 'No se puede eliminar el proveedor porque tiene compras registradas.');
        }
        $proveedore->delete();
        return back()->with('success', 'Proveedor eliminado correctamente.');
    }
}

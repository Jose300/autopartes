<?php

namespace App\Http\Controllers\Autopartes;

use App\Http\Controllers\Controller;
use App\Models\Cliente;
use Illuminate\Http\Request;

class ClienteController extends Controller
{
    public function index(Request $request)
    {
        $query = Cliente::query();
        if ($search = $request->get('q')) {
            $query->where('nombre', 'like', "%{$search}%")
                  ->orWhere('documento', 'like', "%{$search}%");
        }
        $clientes = $query->orderBy('nombre')->get();
        return view('autopartes.clientes.index', compact('clientes'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'documento' => 'required|string|max:30|unique:clientes,documento',
            'nombre' => 'required|string|max:150',
            'telefono' => 'nullable|string|max:30',
            'email' => 'nullable|email|max:120',
            'direccion' => 'nullable|string|max:255',
        ]);
        $data['estado'] = $request->boolean('estado', true);

        Cliente::create($data);
        return back()->with('success', 'Cliente registrado correctamente.');
    }

    public function update(Request $request, Cliente $cliente)
    {
        $data = $request->validate([
            'documento' => 'required|string|max:30|unique:clientes,documento,' . $cliente->id,
            'nombre' => 'required|string|max:150',
            'telefono' => 'nullable|string|max:30',
            'email' => 'nullable|email|max:120',
            'direccion' => 'nullable|string|max:255',
        ]);
        $data['estado'] = $request->boolean('estado');

        $cliente->update($data);
        return back()->with('success', 'Cliente actualizado correctamente.');
    }

    public function destroy(Cliente $cliente)
    {
        if ($cliente->ventas()->exists()) {
            return back()->with('error', 'No se puede eliminar el cliente porque tiene ventas registradas.');
        }
        $cliente->delete();
        return back()->with('success', 'Cliente eliminado correctamente.');
    }
}

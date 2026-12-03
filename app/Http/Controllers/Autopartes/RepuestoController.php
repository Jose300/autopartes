<?php

namespace App\Http\Controllers\Autopartes;

use App\Http\Controllers\Controller;
use App\Models\Categoria;
use App\Models\InventarioMovimiento;
use App\Models\Marca;
use App\Models\Repuesto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RepuestoController extends Controller
{
    public function index(Request $request)
    {
        $query = Repuesto::with(['categoria', 'marca']);

        if ($search = $request->get('q')) {
            $query->where(function ($q) use ($search) {
                $q->where('codigo', 'like', "%{$search}%")
                  ->orWhere('nombre', 'like', "%{$search}%")
                  ->orWhere('aplicacion', 'like', "%{$search}%");
            });
        }

        if ($categoriaId = $request->get('categoria_id')) {
            $query->where('categoria_id', $categoriaId);
        }

        if ($request->boolean('bajo_stock')) {
            $query->whereColumn('stock', '<=', 'stock_minimo');
        }

        $repuestos = $query->orderBy('nombre')->get();
        $categorias = Categoria::where('estado', true)->orderBy('nombre')->get();
        $marcas = Marca::where('estado', true)->orderBy('nombre')->get();

        return view('autopartes.repuestos.index', compact('repuestos', 'categorias', 'marcas'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'codigo' => 'required|string|max:60|unique:repuestos,codigo',
            'nombre' => 'required|string|max:180',
            'descripcion' => 'nullable|string',
            'aplicacion' => 'nullable|string|max:255',
            'categoria_id' => 'required|exists:categorias,id',
            'marca_id' => 'required|exists:marcas,id',
            'ubicacion' => 'nullable|string|max:80',
            'precio_compra' => 'required|numeric|min:0',
            'precio_venta' => 'required|numeric|min:0',
            'stock' => 'required|integer|min:0',
            'stock_minimo' => 'required|integer|min:0',
        ]);
        $data['estado'] = $request->boolean('estado', true);

        $repuesto = Repuesto::create($data);

        if ($repuesto->stock > 0) {
            InventarioMovimiento::create([
                'repuesto_id' => $repuesto->id,
                'user_id' => Auth::id(),
                'tipo' => 'entrada',
                'cantidad' => $repuesto->stock,
                'stock_anterior' => 0,
                'stock_nuevo' => $repuesto->stock,
                'referencia' => 'STOCK-INICIAL',
                'motivo' => 'Registro inicial de repuesto',
            ]);
        }

        return back()->with('success', 'Repuesto registrado correctamente.');
    }

    public function update(Request $request, Repuesto $repuesto)
    {
        $data = $request->validate([
            'codigo' => 'required|string|max:60|unique:repuestos,codigo,' . $repuesto->id,
            'nombre' => 'required|string|max:180',
            'descripcion' => 'nullable|string',
            'aplicacion' => 'nullable|string|max:255',
            'categoria_id' => 'required|exists:categorias,id',
            'marca_id' => 'required|exists:marcas,id',
            'ubicacion' => 'nullable|string|max:80',
            'precio_compra' => 'required|numeric|min:0',
            'precio_venta' => 'required|numeric|min:0',
            'stock' => 'required|integer|min:0',
            'stock_minimo' => 'required|integer|min:0',
        ]);
        $data['estado'] = $request->boolean('estado');

        $stockAnterior = $repuesto->stock;
        $repuesto->update($data);

        if ($stockAnterior !== (int) $data['stock']) {
            InventarioMovimiento::create([
                'repuesto_id' => $repuesto->id,
                'user_id' => Auth::id(),
                'tipo' => 'ajuste',
                'cantidad' => abs($data['stock'] - $stockAnterior),
                'stock_anterior' => $stockAnterior,
                'stock_nuevo' => $data['stock'],
                'referencia' => 'AJUSTE-MANUAL',
                'motivo' => 'Ajuste manual desde inventario',
            ]);
        }

        return back()->with('success', 'Repuesto actualizado correctamente.');
    }

    public function destroy(Repuesto $repuesto)
    {
        $repuesto->delete();
        return back()->with('success', 'Repuesto eliminado correctamente.');
    }
}

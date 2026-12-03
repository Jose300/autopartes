<?php

namespace App\Http\Controllers\Autopartes;

use App\Http\Controllers\Controller;
use App\Models\Compra;
use App\Models\CompraDetalle;
use App\Models\InventarioMovimiento;
use App\Models\Proveedor;
use App\Models\Repuesto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CompraController extends Controller
{
    public function index(Request $request)
    {
        $query = Compra::with(['proveedor', 'user', 'detalles.repuesto'])
            ->latest('fecha')
            ->latest('id');

        if ($search = $request->get('q')) {
            $query->where(function ($q) use ($search) {
                $q->where('numero_factura', 'like', "%{$search}%")
                  ->orWhereHas('proveedor', fn ($p) => $p->where('nombre', 'like', "%{$search}%"));
            });
        }

        $compras = $query->get();
        $proveedores = Proveedor::where('estado', true)->orderBy('nombre')->get();
        $repuestos = Repuesto::where('estado', true)->orderBy('nombre')->get();

        return view('autopartes.compras.index', compact('compras', 'proveedores', 'repuestos'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'proveedor_id' => 'required|exists:proveedores,id',
            'numero_factura' => 'nullable|string|max:50',
            'fecha' => 'required|date',
            'observaciones' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.repuesto_id' => 'required|exists:repuestos,id',
            'items.*.cantidad' => 'required|integer|min:1',
            'items.*.precio_unitario' => 'required|numeric|min:0',
        ]);

        DB::transaction(function () use ($data) {
            $total = 0;
            foreach ($data['items'] as $item) {
                $total += $item['cantidad'] * $item['precio_unitario'];
            }

            $compra = Compra::create([
                'proveedor_id' => $data['proveedor_id'],
                'numero_factura' => $data['numero_factura'] ?? null,
                'user_id' => Auth::id(),
                'fecha' => $data['fecha'],
                'total' => $total,
                'estado' => 'completada',
                'observaciones' => $data['observaciones'] ?? null,
            ]);

            foreach ($data['items'] as $item) {
                $subtotal = $item['cantidad'] * $item['precio_unitario'];
                CompraDetalle::create([
                    'compra_id' => $compra->id,
                    'repuesto_id' => $item['repuesto_id'],
                    'cantidad' => $item['cantidad'],
                    'precio_unitario' => $item['precio_unitario'],
                    'subtotal' => $subtotal,
                ]);

                $repuesto = Repuesto::lockForUpdate()->findOrFail($item['repuesto_id']);
                $stockAnterior = $repuesto->stock;
                $repuesto->stock += $item['cantidad'];
                $repuesto->precio_compra = $item['precio_unitario'];
                $repuesto->save();

                InventarioMovimiento::create([
                    'repuesto_id' => $repuesto->id,
                    'user_id' => Auth::id(),
                    'tipo' => 'entrada',
                    'cantidad' => $item['cantidad'],
                    'stock_anterior' => $stockAnterior,
                    'stock_nuevo' => $repuesto->stock,
                    'referencia' => 'COMPRA #' . $compra->id,
                    'motivo' => 'Ingreso por compra a proveedor',
                ]);
            }
        });

        return back()->with('success', 'Compra registrada e inventario actualizado correctamente.');
    }

    public function update(Request $request, Compra $compra)
    {
        $data = $request->validate([
            'proveedor_id' => 'required|exists:proveedores,id',
            'numero_factura' => 'nullable|string|max:50',
            'fecha' => 'required|date',
            'observaciones' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.repuesto_id' => 'required|exists:repuestos,id',
            'items.*.cantidad' => 'required|integer|min:1',
            'items.*.precio_unitario' => 'required|numeric|min:0',
        ]);

        DB::transaction(function () use ($data, $compra) {
            foreach ($compra->detalles as $old) {
                $rep = Repuesto::lockForUpdate()->find($old->repuesto_id);
                if ($rep) {
                    $rep->stock = max(0, $rep->stock - $old->cantidad);
                    $rep->save();
                }
            }
            $compra->detalles()->delete();

            $total = 0;
            foreach ($data['items'] as $item) {
                $subtotal = $item['cantidad'] * $item['precio_unitario'];
                $total += $subtotal;

                CompraDetalle::create([
                    'compra_id' => $compra->id,
                    'repuesto_id' => $item['repuesto_id'],
                    'cantidad' => $item['cantidad'],
                    'precio_unitario' => $item['precio_unitario'],
                    'subtotal' => $subtotal,
                ]);

                $rep = Repuesto::lockForUpdate()->findOrFail($item['repuesto_id']);
                $rep->stock += $item['cantidad'];
                $rep->precio_compra = $item['precio_unitario'];
                $rep->save();
            }

            $compra->update([
                'proveedor_id' => $data['proveedor_id'],
                'numero_factura' => $data['numero_factura'] ?? null,
                'fecha' => $data['fecha'],
                'total' => $total,
                'observaciones' => $data['observaciones'] ?? null,
            ]);
        });

        return back()->with('success', 'Compra y monto actualizados correctamente.');
    }

    public function destroy(Compra $compra)
    {
        DB::transaction(function () use ($compra) {
            if ($compra->estado === 'completada') {
                foreach ($compra->detalles as $det) {
                    $repuesto = Repuesto::lockForUpdate()->find($det->repuesto_id);
                    if ($repuesto) {
                        $stockAnterior = $repuesto->stock;
                        $repuesto->stock = max(0, $repuesto->stock - $det->cantidad);
                        $repuesto->save();

                        InventarioMovimiento::create([
                            'repuesto_id' => $repuesto->id,
                            'user_id' => Auth::id(),
                            'tipo' => 'salida',
                            'cantidad' => $det->cantidad,
                            'stock_anterior' => $stockAnterior,
                            'stock_nuevo' => $repuesto->stock,
                            'referencia' => 'ELIM-COMPRA #' . $compra->id,
                            'motivo' => 'Reverso por eliminación de compra',
                        ]);
                    }
                }
            }
            $compra->delete();
        });

        return back()->with('success', 'Compra eliminada y stock revertido correctamente.');
    }
}

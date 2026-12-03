<?php

namespace App\Http\Controllers\Autopartes;

use App\Http\Controllers\Controller;
use App\Models\Cliente;
use App\Models\InventarioMovimiento;
use App\Models\Repuesto;
use App\Models\Venta;
use App\Models\VentaDetalle;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class VentaController extends Controller
{
    public function index(Request $request)
    {
        $query = Venta::with(['cliente', 'user', 'detalles.repuesto'])
            ->latest('fecha')
            ->latest('id');

        if ($search = $request->get('q')) {
            $query->where(function ($q) use ($search) {
                $q->where('numero_comprobante', 'like', "%{$search}%")
                  ->orWhere('referencia_pago', 'like', "%{$search}%")
                  ->orWhereHas('cliente', fn ($c) => $c->where('nombre', 'like', "%{$search}%"));
            });
        }
        if ($metodo = $request->get('metodo_pago')) {
            $query->where('metodo_pago', $metodo);
        }

        $ventas = $query->get();
        $clientes = Cliente::where('estado', true)->orderBy('nombre')->get();
        $repuestos = Repuesto::where('estado', true)->where('stock', '>', 0)->orderBy('nombre')->get();

        return view('autopartes.ventas.index', compact('ventas', 'clientes', 'repuestos'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'cliente_id' => 'required|exists:clientes,id',
            'fecha' => 'required|date',
            'metodo_pago' => 'required|in:efectivo,transferencia,pago_movil,tarjeta,mixto',
            'referencia_pago' => 'required_if:metodo_pago,transferencia,pago_movil|nullable|string|max:80',
            'observaciones' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.repuesto_id' => 'required|exists:repuestos,id',
            'items.*.cantidad' => 'required|integer|min:1',
            'items.*.precio_unitario' => 'required|numeric|min:0',
        ]);

        try {
            DB::transaction(function () use ($data) {
                $subtotal = 0;
                foreach ($data['items'] as $item) {
                    $subtotal += $item['cantidad'] * $item['precio_unitario'];
                }
                $impuesto = round($subtotal * 0.16, 2);
                $total = $subtotal + $impuesto;

                $numero = 'V-' . date('Ymd') . '-' . str_pad((Venta::max('id') ?? 0) + 1, 5, '0', STR_PAD_LEFT);

                $venta = Venta::create([
                    'numero_comprobante' => $numero,
                    'cliente_id' => $data['cliente_id'],
                    'user_id' => Auth::id(),
                    'fecha' => $data['fecha'],
                    'subtotal' => $subtotal,
                    'impuesto' => $impuesto,
                    'total' => $total,
                    'metodo_pago' => $data['metodo_pago'],
                    'referencia_pago' => in_array($data['metodo_pago'], ['transferencia', 'pago_movil']) ? ($data['referencia_pago'] ?? null) : null,
                    'estado' => 'completada',
                    'observaciones' => $data['observaciones'] ?? null,
                ]);

                foreach ($data['items'] as $item) {
                    $repuesto = Repuesto::lockForUpdate()->findOrFail($item['repuesto_id']);
                    if ($repuesto->stock < $item['cantidad']) {
                        throw new \RuntimeException("Stock insuficiente para {$repuesto->nombre} (disponible: {$repuesto->stock}).");
                    }

                    VentaDetalle::create([
                        'venta_id' => $venta->id,
                        'repuesto_id' => $repuesto->id,
                        'cantidad' => $item['cantidad'],
                        'precio_unitario' => $item['precio_unitario'],
                        'subtotal' => $item['cantidad'] * $item['precio_unitario'],
                    ]);

                    $stockAnterior = $repuesto->stock;
                    $repuesto->stock -= $item['cantidad'];
                    $repuesto->save();

                    InventarioMovimiento::create([
                        'repuesto_id' => $repuesto->id,
                        'user_id' => Auth::id(),
                        'tipo' => 'salida',
                        'cantidad' => $item['cantidad'],
                        'stock_anterior' => $stockAnterior,
                        'stock_nuevo' => $repuesto->stock,
                        'referencia' => $numero,
                        'motivo' => 'Salida por venta',
                    ]);
                }
            });
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Venta registrada correctamente.');
    }
}

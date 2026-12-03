<?php

namespace App\Http\Controllers\Autopartes;

use App\Http\Controllers\Controller;
use App\Models\InventarioMovimiento;
use Illuminate\Http\Request;

class KardexController extends Controller
{
    public function index(Request $request)
    {
        $query = InventarioMovimiento::with(['repuesto', 'user'])->latest('id');

        if ($search = $request->get('q')) {
            $query->where(function ($q) use ($search) {
                $q->where('referencia', 'like', "%{$search}%")
                  ->orWhereHas('repuesto', fn ($r) => $r->where('codigo', 'like', "%{$search}%")->orWhere('nombre', 'like', "%{$search}%"));
            });
        }
        if ($tipo = $request->get('tipo')) {
            $query->where('tipo', $tipo);
        }

        $movimientos = $query->get();
        return view('autopartes.kardex.index', compact('movimientos'));
    }
}

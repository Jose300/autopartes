<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Repuesto extends Model
{
    protected $fillable = [
        'codigo', 'nombre', 'descripcion', 'aplicacion',
        'categoria_id', 'marca_id', 'ubicacion',
        'precio_compra', 'precio_venta', 'stock', 'stock_minimo', 'estado',
    ];

    protected $casts = [
        'precio_compra' => 'decimal:2',
        'precio_venta' => 'decimal:2',
        'estado' => 'boolean',
    ];

    public function categoria()
    {
        return $this->belongsTo(Categoria::class);
    }

    public function marca()
    {
        return $this->belongsTo(Marca::class);
    }

    public function movimientos()
    {
        return $this->hasMany(InventarioMovimiento::class);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VentaDetalle extends Model
{
    protected $fillable = ['venta_id', 'repuesto_id', 'cantidad', 'precio_unitario', 'subtotal'];

    protected $casts = ['precio_unitario' => 'decimal:2', 'subtotal' => 'decimal:2'];

    public function venta()
    {
        return $this->belongsTo(Venta::class);
    }

    public function repuesto()
    {
        return $this->belongsTo(Repuesto::class);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Compra extends Model
{
    protected $fillable = ['numero_factura', 'proveedor_id', 'user_id', 'fecha', 'total', 'estado', 'observaciones'];

    protected $casts = ['fecha' => 'date', 'total' => 'decimal:2'];

    public function proveedor()
    {
        return $this->belongsTo(Proveedor::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function detalles()
    {
        return $this->hasMany(CompraDetalle::class);
    }
}

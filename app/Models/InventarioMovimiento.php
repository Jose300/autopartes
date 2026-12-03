<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InventarioMovimiento extends Model
{
    protected $fillable = [
        'repuesto_id', 'user_id', 'tipo', 'cantidad',
        'stock_anterior', 'stock_nuevo', 'referencia', 'motivo',
    ];

    public function repuesto()
    {
        return $this->belongsTo(Repuesto::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}

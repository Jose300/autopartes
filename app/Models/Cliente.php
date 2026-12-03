<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Cliente extends Model
{
    protected $fillable = ['documento', 'nombre', 'telefono', 'email', 'direccion', 'estado'];

    protected $casts = ['estado' => 'boolean'];

    public function ventas()
    {
        return $this->hasMany(Venta::class);
    }
}

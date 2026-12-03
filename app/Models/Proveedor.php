<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Proveedor extends Model
{
    protected $table = 'proveedores';

    protected $fillable = ['documento', 'nombre', 'telefono', 'email', 'direccion', 'estado'];

    protected $casts = ['estado' => 'boolean'];

    public function compras()
    {
        return $this->hasMany(Compra::class);
    }
}

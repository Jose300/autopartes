<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Marca extends Model
{
    protected $fillable = ['nombre', 'tipo', 'estado'];

    protected $casts = ['estado' => 'boolean'];

    public function repuestos()
    {
        return $this->hasMany(Repuesto::class);
    }
}

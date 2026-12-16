<?php

namespace App\Models;

use App\Models\Concerns\BelongsToEmpresa;
use Illuminate\Database\Eloquent\Model;

class Material extends Model
{
    use \Illuminate\Database\Eloquent\SoftDeletes, BelongsToEmpresa;
    protected $table = 'materiales';
    protected $fillable = ['nombre', 'tipo', 'unidad', 'precio_unitario', 'stock', 'stock_minimo', 'descripcion'];

    // Un Material puede haber sido usado en muchos Encargos diferentes
    public function usos_materiales()
    {
        return $this->hasMany(UsoMaterial::class);
    }
}

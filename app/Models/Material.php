<?php

namespace App\Models;

use App\Models\Concerns\BelongsToEmpresa;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Material extends Model
{
    use SoftDeletes, BelongsToEmpresa;

    protected $table = 'materiales';

    protected $fillable = [
        'proveedor_id',
        'nombre',
        'sku',
        'tipo',
        'unidad',
        'precio_unitario',
        'precio_coste',
        'stock',
        'stock_minimo',
        'descripcion',
    ];

    public function proveedor()
    {
        return $this->belongsTo(Proveedor::class, 'proveedor_id')->withTrashed();
    }

    public function usos_materiales()
    {
        return $this->hasMany(UsoMaterial::class);
    }

    public function movimientos()
    {
        return $this->hasMany(MovimientoStock::class)->latest();
    }
}

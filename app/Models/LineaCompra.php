<?php

namespace App\Models;

use App\Models\Concerns\BelongsToEmpresa;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class LineaCompra extends Model
{
    use SoftDeletes, BelongsToEmpresa;

    protected $table = 'lineas_compra';

    protected $fillable = [
        'compra_id',
        'material_id',
        'cantidad',
        'coste_unitario',
        'iva_porcentaje',
        'total_linea',
    ];

    protected function casts(): array
    {
        return [
            'cantidad' => 'decimal:2',
            'coste_unitario' => 'decimal:2',
            'iva_porcentaje' => 'decimal:2',
            'total_linea' => 'decimal:2',
        ];
    }

    public function compra()
    {
        return $this->belongsTo(Compra::class);
    }

    public function material()
    {
        return $this->belongsTo(Material::class)->withTrashed();
    }
}

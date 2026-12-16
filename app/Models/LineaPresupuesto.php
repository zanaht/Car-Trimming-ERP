<?php

namespace App\Models;

use App\Models\Concerns\BelongsToEmpresa;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class LineaPresupuesto extends Model
{
    use SoftDeletes, BelongsToEmpresa;

    protected $table = 'lineas_presupuesto';

    protected $fillable = [
        'presupuesto_id',
        'material_id',
        'tipo',
        'concepto',
        'cantidad',
        'precio_unitario',
        'descuento',
        'iva_porcentaje',
        'total_linea',
    ];

    protected function casts(): array
    {
        return [
            'cantidad' => 'decimal:2',
            'precio_unitario' => 'decimal:2',
            'descuento' => 'decimal:2',
            'iva_porcentaje' => 'decimal:2',
            'total_linea' => 'decimal:2',
        ];
    }

    public function presupuesto()
    {
        return $this->belongsTo(Presupuesto::class);
    }

    public function material()
    {
        return $this->belongsTo(Material::class);
    }
}

<?php

namespace App\Models;

use App\Models\Concerns\BelongsToEmpresa;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Presupuesto extends Model
{
    use SoftDeletes, BelongsToEmpresa;

    protected $fillable = [
        'encargo_id',
        'numero',
        'estimacion_inicial',
        'precio_materiales',
        'precio_horas',
        'iva_porcentaje',
        'subtotal',
        'iva_total',
        'total',
        'aceptado',
        'valido_hasta',
        'notas',
    ];

    protected function casts(): array
    {
        return [
            'precio_materiales' => 'decimal:2',
            'precio_horas' => 'decimal:2',
            'iva_porcentaje' => 'decimal:2',
            'subtotal' => 'decimal:2',
            'iva_total' => 'decimal:2',
            'total' => 'decimal:2',
            'aceptado' => 'boolean',
            'valido_hasta' => 'date',
        ];
    }

    public function getCodigoMostradoAttribute(): string
    {
        return $this->numero ?: ('PRE-' . str_pad((string) $this->id, 5, '0', STR_PAD_LEFT));
    }

    public function encargo()
    {
        return $this->belongsTo(Encargo::class)->withTrashed();
    }

    public function lineas()
    {
        return $this->hasMany(LineaPresupuesto::class);
    }
}

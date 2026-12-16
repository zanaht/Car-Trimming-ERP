<?php

namespace App\Models;

use App\Models\Concerns\BelongsToEmpresa;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Factura extends Model
{
    use SoftDeletes, BelongsToEmpresa;

    public const ESTADOS = [
        'borrador' => ['label' => 'Borrador', 'color' => 'secondary'],
        'pendiente' => ['label' => 'Pendiente', 'color' => 'danger'],
        'parcial' => ['label' => 'Pago Parcial', 'color' => 'warning'],
        'pagada' => ['label' => 'Pagada', 'color' => 'success'],
        'anulada' => ['label' => 'Anulada', 'color' => 'dark'],
    ];

    protected $fillable = [
        'encargo_id',
        'serie',
        'numero',
        'codigo',
        'tipo',
        'fecha_emision',
        'fecha_vencimiento',
        'iva_porcentaje',
        'subtotal',
        'iva_total',
        'importe_total',
        'total_pagado',
        'pagado',
        'estado',
        'fecha_pago',
        'notas',
    ];

    protected function casts(): array
    {
        return [
            'fecha_emision' => 'date',
            'fecha_vencimiento' => 'date',
            'fecha_pago' => 'date',
            'iva_porcentaje' => 'decimal:2',
            'subtotal' => 'decimal:2',
            'iva_total' => 'decimal:2',
            'importe_total' => 'decimal:2',
            'total_pagado' => 'decimal:2',
            'pagado' => 'boolean',
        ];
    }

    public function getCodigoMostradoAttribute(): string
    {
        return $this->codigo ?: ('FAC-' . str_pad((string) $this->id, 5, '0', STR_PAD_LEFT));
    }

    public function getPendienteCobroAttribute(): float
    {
        return max(0, round((float) $this->importe_total - (float) $this->total_pagado, 2));
    }

    public function encargo()
    {
        return $this->belongsTo(Encargo::class)->withTrashed();
    }

    public function lineas()
    {
        return $this->hasMany(LineaFactura::class);
    }

    public function pagos()
    {
        return $this->hasMany(PagoFactura::class)->latest('fecha_pago');
    }
}

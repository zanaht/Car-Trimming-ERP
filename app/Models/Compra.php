<?php

namespace App\Models;

use App\Models\Concerns\BelongsToEmpresa;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Compra extends Model
{
    use SoftDeletes, BelongsToEmpresa;

    protected $table = 'compras';

    public const ESTADOS = [
        'borrador' => ['label' => 'Borrador', 'color' => 'secondary'],
        'pedido' => ['label' => 'Pedido Enviado', 'color' => 'warning'],
        'recibido' => ['label' => 'Recibido en Almacén', 'color' => 'success'],
        'cancelado' => ['label' => 'Cancelado', 'color' => 'danger'],
    ];

    protected $fillable = [
        'proveedor_id',
        'user_id',
        'codigo',
        'fecha_pedido',
        'fecha_recepcion',
        'estado',
        'subtotal',
        'iva_total',
        'total',
        'notas',
    ];

    protected function casts(): array
    {
        return [
            'fecha_pedido' => 'date',
            'fecha_recepcion' => 'date',
            'subtotal' => 'decimal:2',
            'iva_total' => 'decimal:2',
            'total' => 'decimal:2',
        ];
    }

    public function getCodigoMostradoAttribute(): string
    {
        return $this->codigo ?: ('CMP-' . str_pad((string) $this->id, 5, '0', STR_PAD_LEFT));
    }

    public function proveedor()
    {
        return $this->belongsTo(Proveedor::class)->withTrashed();
    }

    public function usuario()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function lineas()
    {
        return $this->hasMany(LineaCompra::class);
    }

    public function movimientos()
    {
        return $this->hasMany(MovimientoStock::class);
    }
}

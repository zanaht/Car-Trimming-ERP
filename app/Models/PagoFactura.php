<?php

namespace App\Models;

use App\Models\Concerns\BelongsToEmpresa;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PagoFactura extends Model
{
    use SoftDeletes, BelongsToEmpresa;

    protected $table = 'pagos_factura';

    public const METODOS = [
        'efectivo' => 'Efectivo',
        'tarjeta' => 'Tarjeta',
        'transferencia' => 'Transferencia',
        'bizum' => 'Bizum',
    ];

    protected $fillable = [
        'factura_id',
        'user_id',
        'importe',
        'metodo',
        'es_anticipo',
        'fecha_pago',
        'referencia',
        'notas',
    ];

    protected function casts(): array
    {
        return [
            'importe' => 'decimal:2',
            'es_anticipo' => 'boolean',
            'fecha_pago' => 'date',
        ];
    }

    public function factura()
    {
        return $this->belongsTo(Factura::class);
    }

    public function usuario()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}

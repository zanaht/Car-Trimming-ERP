<?php

namespace App\Models;

use App\Models\Concerns\BelongsToEmpresa;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class MovimientoStock extends Model
{
    use SoftDeletes, BelongsToEmpresa;

    protected $table = 'movimientos_stock';

    protected $fillable = [
        'material_id',
        'user_id',
        'compra_id',
        'encargo_id',
        'tipo',
        'cantidad',
        'stock_anterior',
        'stock_nuevo',
        'motivo',
    ];

    protected function casts(): array
    {
        return [
            'cantidad' => 'decimal:2',
            'stock_anterior' => 'decimal:2',
            'stock_nuevo' => 'decimal:2',
        ];
    }

    public function material()
    {
        return $this->belongsTo(Material::class)->withTrashed();
    }

    public function compra()
    {
        return $this->belongsTo(Compra::class);
    }

    public function encargo()
    {
        return $this->belongsTo(Encargo::class)->withTrashed();
    }

    public function usuario()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}

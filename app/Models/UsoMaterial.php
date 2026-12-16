<?php

namespace App\Models;

use App\Models\Concerns\BelongsToEmpresa;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class UsoMaterial extends Model
{
    use \Illuminate\Database\Eloquent\SoftDeletes, BelongsToEmpresa;
    // Le indicamos a Laravel el nombre exacto de la tabla, ya que al ser 
    // un nombre compuesto se lia
    protected $table = 'usos_materiales';

    // Estos son los campos que permitimos rellenar de golpe. 
    // Es una barrera de seguridad para que no nos metan datos donde no toca.
    protected $fillable = ['encargo_id', 'material_id', 'cantidad', 'costo_total'];

    /**
     * Relación: Un uso de material pertenece a un encargo concreto.
     * Esto me permite saber, por ejemplo, en qué coche se usaron estos materiales.
     */
    public function encargo()
    {
        return $this->belongsTo(Encargo::class)->withTrashed();
    }

    /**
     * Relación: Cada registro de esta tabla apunta a un material del almacén.
     * Con esto puedo sacar el nombre, la marca o el precio unitario del producto.
     */
    public function material()
    {
        return $this->belongsTo(Material::class);
    }

    protected static function booted()
    {
        static::creating(function (UsoMaterial $uso) {
            static::consumirStock($uso->material_id, $uso->cantidad);
        });

        static::updating(function (UsoMaterial $uso) {
            $materialAnterior = $uso->getOriginal('material_id');
            $cantidadAnterior = $uso->getOriginal('cantidad');

            if ((int) $materialAnterior === (int) $uso->material_id) {
                $delta = $uso->cantidad - $cantidadAnterior;
                if ($delta > 0) {
                    static::consumirStock($uso->material_id, $delta);
                } elseif ($delta < 0) {
                    static::devolverStock($uso->material_id, abs($delta));
                }
            } else {
                static::devolverStock($materialAnterior, $cantidadAnterior);
                static::consumirStock($uso->material_id, $uso->cantidad);
            }
        });

        static::deleting(function (UsoMaterial $uso) {
            if ($uso->isForceDeleting()) {
                return;
            }
            static::devolverStock($uso->material_id, $uso->cantidad);
        });
    }

    protected static function consumirStock($materialId, $cantidad): void
    {
        $material = Material::lockForUpdate()->find($materialId);
        if (!$material) {
            throw ValidationException::withMessages([
                'material_id' => 'El material no existe o está dado de baja.',
            ]);
        }

        $disponible = round((float) $material->stock, 2);
        $pedido = round((float) $cantidad, 2);
        if ($disponible < $pedido) {
            throw ValidationException::withMessages([
                'cantidad' => "No hay stock suficiente de {$material->nombre}. Disponible: {$material->stock}.",
            ]);
        }

        $material->decrement('stock', $cantidad);
    }

    protected static function devolverStock($materialId, $cantidad): void
    {
        $material = Material::withTrashed()->lockForUpdate()->find($materialId);
        if ($material) {
            $material->increment('stock', $cantidad);
        }
    }
}
<?php

namespace App\Models;

use App\Models\Concerns\BelongsToEmpresa;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Proveedor extends Model
{
    use HasFactory, SoftDeletes, BelongsToEmpresa;

    protected $table = 'proveedores';

    public const CATEGORIAS = [
        'Tejidos y pieles',
        'Espumas y rellenos',
        'Hilos y sistemas de costura',
        'Elementos metálicos y fijaciones',
        'Adhesivos y selladores',
        'Preparación de superficies',
        'General',
    ];

    protected $fillable = [
        'nombre',
        'nif_cif',
        'persona_contacto',
        'telefono',
        'email',
        'direccion',
        'categoria_principal',
        'notas',
    ];

    public function materiales()
    {
        return $this->hasMany(Material::class, 'proveedor_id');
    }

    public function compras()
    {
        return $this->hasMany(Compra::class, 'proveedor_id')->latest('fecha_pedido');
    }
}

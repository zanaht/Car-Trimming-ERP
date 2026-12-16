<?php

namespace App\Models;

use App\Models\Concerns\BelongsToEmpresa;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Cliente extends Model
{
    use HasFactory, SoftDeletes, BelongsToEmpresa;

    public const TIPOS = [
        'particular' => 'Particular',
        'concesionario' => 'Concesionario / Compraventa',
        'flota' => 'Empresa / Flota',
    ];

    protected $fillable = [
        'tipo_cliente',
        'nombre',
        'apellido',
        'razon_social',
        'nif_cif',
        'telefono',
        'correo',
        'direccion_fiscal',
        'ciudad',
        'codigo_postal',
        'origen',
        'notas_crm',
    ];

    public function getNombreMostradoAttribute(): string
    {
        if ($this->tipo_cliente !== 'particular' && !empty($this->razon_social)) {
            return $this->razon_social;
        }

        return trim($this->nombre . ' ' . ($this->apellido ?? ''));
    }

    public function vehiculos()
    {
        return $this->hasMany(Vehiculo::class);
    }

    public function solicitudes()
    {
        return $this->hasMany(SolicitudPresupuesto::class);
    }

    public function interacciones()
    {
        return $this->hasMany(InteraccionCrm::class)->latest();
    }

    protected static function booted(): void
    {
        static::deleting(function ($cliente) {
            $cliente->vehiculos()->delete();
        });
    }
}

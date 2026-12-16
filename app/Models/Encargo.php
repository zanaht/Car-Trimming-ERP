<?php

namespace App\Models;

use App\Models\Concerns\BelongsToEmpresa;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Encargo extends Model
{
    use HasFactory, \Illuminate\Database\Eloquent\SoftDeletes, BelongsToEmpresa;
    protected $fillable = ['vehiculo_id', 'descripcion', 'estado', 'fecha_entrada', 'fecha_salida', 'cita_revision', 'hora_cita', 'cita_recogida', 'recordatorio_enviado', 'notas_internas'];

    // El Encargo pertenece a un Vehículo específico
    public function vehiculo()
    {
        return $this->belongsTo(Vehiculo::class)->withTrashed();
    }

    // Relación 1 a 1: Cada encargo tiene un presupuesto único
    public function presupuesto()
    {
        return $this->hasOne(Presupuesto::class);
    }

    // Relación 1 a 1: Cada encargo genera una factura final
    public function factura()
    {
        return $this->hasOne(Factura::class);
    }

    // Relaciones 1 a N: Un trabajo puede tener varias fotos, citas y uso de piezas
    public function citas()
    {
        return $this->hasMany(Cita::class);
    }
    public function fotos()
    {
        return $this->hasMany(Foto::class);
    }
    public function materiales()
    {
        return $this->belongsToMany(Material::class, 'usos_materiales')
            ->withPivot('cantidad', 'costo_total')
            ->withTimestamps();
    }

    public function usos_materiales()
    {
        return $this->hasMany(UsoMaterial::class);
    }

    protected static function booted()
    {
        static::deleting(function ($encargo) {
            if ($encargo->presupuesto) {
                $encargo->presupuesto->delete();
            }
            $encargo->citas()->delete();
            $encargo->fotos()->delete();
            // Borrado por modelo para devolver el stock. detach() no dispara esos eventos.
            $encargo->usos_materiales()->get()->each->delete();
        });
    }
}

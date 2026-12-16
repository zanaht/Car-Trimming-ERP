<?php

namespace App\Models;

use App\Models\Concerns\BelongsToEmpresa;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class SolicitudPresupuesto extends Model
{
    use HasFactory, SoftDeletes, BelongsToEmpresa;

    protected $table = 'solicitudes_presupuesto';

    public const ETAPAS = [
        'nuevo' => ['label' => 'Nuevo Lead', 'color' => 'primary'],
        'contactado' => ['label' => 'Contactado', 'color' => 'info'],
        'presupuestado' => ['label' => 'Presupuesto Enviado', 'color' => 'warning'],
        'ganado' => ['label' => 'Ganado / En Taller', 'color' => 'success'],
        'perdido' => ['label' => 'Perdido', 'color' => 'secondary'],
    ];

    public const CANALES = [
        'whatsapp' => 'WhatsApp',
        'telefono' => 'Teléfono',
        'web' => 'Formulario Web',
        'presencial' => 'Presencial en taller',
        'concesionario' => 'Concesionario / B2B',
        'instagram' => 'Instagram / Redes',
    ];

    public const SERVICIOS = [
        'techo' => 'Tapizado de techo',
        'volante' => 'Tapizado de volante',
        'asientos' => 'Asientos / Tapicería completa',
        'paneles' => 'Paneles de puerta',
        'capota' => 'Capota descapotable',
        'reparacion' => 'Reparación puntual / espuma',
        'otro' => 'Otro trabajo de tapicería',
    ];

    protected $fillable = [
        'cliente_id',
        'asignado_a',
        'encargo_id',
        'nombre_contacto',
        'telefono',
        'correo',
        'canal_origen',
        'vehiculo_texto',
        'servicio_solicitado',
        'descripcion',
        'importe_estimado',
        'etapa',
        'motivo_perdida',
        'fecha_proximo_seguimiento',
    ];

    protected function casts(): array
    {
        return [
            'importe_estimado' => 'decimal:2',
            'fecha_proximo_seguimiento' => 'date',
        ];
    }

    public function cliente()
    {
        return $this->belongsTo(Cliente::class)->withTrashed();
    }

    public function asignado()
    {
        return $this->belongsTo(User::class, 'asignado_a');
    }

    public function encargo()
    {
        return $this->belongsTo(Encargo::class)->withTrashed();
    }

    public function interacciones()
    {
        return $this->hasMany(InteraccionCrm::class, 'solicitud_id')->latest();
    }
}

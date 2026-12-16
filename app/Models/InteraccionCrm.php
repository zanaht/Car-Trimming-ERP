<?php

namespace App\Models;

use App\Models\Concerns\BelongsToEmpresa;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class InteraccionCrm extends Model
{
    use HasFactory, SoftDeletes, BelongsToEmpresa;

    protected $table = 'interacciones_crm';

    public const TIPOS = [
        'nota' => ['label' => 'Nota interna', 'icon' => 'ri-sticky-note-line', 'color' => 'secondary'],
        'llamada' => ['label' => 'Llamada', 'icon' => 'ri-phone-line', 'color' => 'primary'],
        'whatsapp' => ['label' => 'WhatsApp', 'icon' => 'ri-whatsapp-line', 'color' => 'success'],
        'email' => ['label' => 'Email', 'icon' => 'ri-mail-line', 'color' => 'info'],
        'reunion' => ['label' => 'Visita en taller', 'icon' => 'ri-store-2-line', 'color' => 'warning'],
    ];

    protected $fillable = [
        'cliente_id',
        'solicitud_id',
        'user_id',
        'tipo',
        'resumen',
        'fecha_recordatorio',
        'completada',
    ];

    protected function casts(): array
    {
        return [
            'fecha_recordatorio' => 'date',
            'completada' => 'boolean',
        ];
    }

    public function cliente()
    {
        return $this->belongsTo(Cliente::class)->withTrashed();
    }

    public function solicitud()
    {
        return $this->belongsTo(SolicitudPresupuesto::class, 'solicitud_id')->withTrashed();
    }

    public function autor()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}

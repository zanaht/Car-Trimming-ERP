<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Empresa extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'nombre',
        'slug',
        'nif',
        'email',
        'telefono',
        'direccion',
        'ciudad',
        'codigo_postal',
        'logo_path',
        'moneda',
        'iva_defecto',
        'serie_factura',
        'siguiente_numero_factura',
        'plan',
        'stripe_id',
        'estado_suscripcion',
        'trial_ends_at',
        'activo',
    ];

    protected function casts(): array
    {
        return [
            'iva_defecto' => 'decimal:2',
            'siguiente_numero_factura' => 'integer',
            'trial_ends_at' => 'datetime',
            'activo' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Empresa $empresa) {
            if (empty($empresa->slug)) {
                $baseSlug = Str::slug($empresa->nombre);
                $slug = $baseSlug ?: 'taller';
                $counter = 1;
                while (static::withTrashed()->where('slug', $slug)->exists()) {
                    $slug = ($baseSlug ?: 'taller') . '-' . $counter++;
                }
                $empresa->slug = $slug;
            }
        });
    }

    public function users()
    {
        return $this->hasMany(User::class);
    }

    public function clientes()
    {
        return $this->hasMany(Cliente::class);
    }

    public function vehiculos()
    {
        return $this->hasMany(Vehiculo::class);
    }

    public function encargos()
    {
        return $this->hasMany(Encargo::class);
    }

    public function materiales()
    {
        return $this->hasMany(Material::class);
    }

    public function citas()
    {
        return $this->hasMany(Cita::class);
    }

    public function fotos()
    {
        return $this->hasMany(Foto::class);
    }

    public function presupuestos()
    {
        return $this->hasMany(Presupuesto::class);
    }

    public function facturas()
    {
        return $this->hasMany(Factura::class);
    }

    public function planConfig(): array
    {
        $plans = config('saas.plans', []);
        return $plans[$this->plan] ?? ($plans['free'] ?? [
            'nombre' => 'Prueba Gratuita',
            'precio_mensual' => 0,
            'max_usuarios' => 2,
            'descripcion' => '',
        ]);
    }

    public function maxUsuarios(): ?int
    {
        $max = $this->planConfig()['max_usuarios'] ?? null;
        return $max !== null ? (int) $max : null;
    }

    public function puedeAgregarUsuario(): bool
    {
        $max = $this->maxUsuarios();
        if ($max === null) {
            return true;
        }

        return $this->users()->count() < $max;
    }

    public function trialExpirado(): bool
    {
        return $this->estado_suscripcion === 'trial'
            && $this->trial_ends_at !== null
            && $this->trial_ends_at->isPast();
    }

    public function suscripcionVigente(): bool
    {
        if (!$this->activo) {
            return false;
        }

        if ($this->trialExpirado()) {
            return false;
        }

        return !in_array($this->estado_suscripcion, ['suspended', 'canceled', 'pending'], true);
    }
}

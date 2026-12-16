<?php

namespace App\Models\Concerns;

use App\Models\Empresa;
use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait BelongsToEmpresa
{
    public static function bootBelongsToEmpresa(): void
    {
        static::addGlobalScope('empresa', function (Builder $builder) {
            $empresaId = TenantContext::currentId();
            if ($empresaId !== null) {
                $builder->where($builder->qualifyColumn('empresa_id'), $empresaId);
            }
        });

        static::creating(function (Model $model) {
            if (empty($model->empresa_id)) {
                $empresaId = TenantContext::currentId();
                if ($empresaId !== null) {
                    $model->empresa_id = $empresaId;
                }
            }
        });
    }

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class);
    }

    public function scopeForEmpresa(Builder $query, int|Empresa $empresa): Builder
    {
        $empresaId = $empresa instanceof Empresa ? $empresa->id : $empresa;

        return $query->withoutGlobalScope('empresa')
            ->where($query->qualifyColumn('empresa_id'), $empresaId);
    }
}

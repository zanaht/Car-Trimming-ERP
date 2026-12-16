<?php

namespace App\Support;

use App\Models\Empresa;
use Illuminate\Support\Facades\Auth;

class TenantContext
{
    private static ?int $overrideEmpresaId = null;

    /**
     * Devuelve el ID de la empresa activa (override explícito o usuario autenticado).
     */
    public static function currentId(): ?int
    {
        if (self::$overrideEmpresaId !== null) {
            return self::$overrideEmpresaId;
        }

        if (Auth::hasUser()) {
            $empresaId = Auth::user()?->empresa_id;
            return $empresaId !== null ? (int) $empresaId : null;
        }

        return null;
    }

    public static function set(?int $empresaId): void
    {
        self::$overrideEmpresaId = $empresaId;
    }

    public static function clear(): void
    {
        self::$overrideEmpresaId = null;
    }

    /**
     * Ejecuta una operación en el contexto aislado de una empresa concreta.
     *
     * @template TReturn
     * @param  callable(): TReturn  $callback
     * @return TReturn
     */
    public static function runAs(int|Empresa $empresa, callable $callback): mixed
    {
        $previous = self::$overrideEmpresaId;
        self::$overrideEmpresaId = $empresa instanceof Empresa ? $empresa->id : $empresa;

        try {
            return $callback();
        } finally {
            self::$overrideEmpresaId = $previous;
        }
    }
}

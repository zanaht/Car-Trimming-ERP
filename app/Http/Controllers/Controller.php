<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

abstract class Controller
{
    use AuthorizesRequests;

    protected function tenantExists(string $table, string $column = 'id'): Exists
    {
        return Rule::exists($table, $column)->where(function ($query) {
            $empresaId = auth()->user()?->empresa_id;
            if ($empresaId !== null) {
                $query->where('empresa_id', $empresaId);
            }
        });
    }
}

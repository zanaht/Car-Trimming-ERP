<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class IsSuperAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = auth()->user();

        if (!$user || !$user->is_superadmin) {
            abort(403, 'Acceso restringido al propietario de la plataforma SaaS.');
        }

        return $next($request);
    }
}

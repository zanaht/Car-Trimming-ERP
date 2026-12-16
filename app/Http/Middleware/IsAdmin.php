<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class IsAdmin
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = auth()->user();

        if ($user && !$user->esAdmin()) {
            abort_if($request->expectsJson(), 403, 'Solo el administrador del taller puede realizar esta acción.');

            return back()->with('error', 'No tienes acceso a estas funcionalidades. Solo el administrador puede modificar la información.');
        }

        return $next($request);
    }
}

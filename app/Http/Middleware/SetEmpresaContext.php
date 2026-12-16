<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class SetEmpresaContext
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        if (!$user) {
            return redirect()->route('login');
        }

        if (!$user->is_approved) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'email' => 'Tu cuenta está pendiente de aprobación por parte de un administrador.',
            ]);
        }

        if (!$user->empresa_id || !$user->empresa || !$user->empresa->activo) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'email' => 'Tu taller no está activo o no tiene una empresa asignada.',
            ]);
        }

        setPermissionsTeamId($user->empresa_id);

        if (
            !$user->is_superadmin
            && !$user->empresa->suscripcionVigente()
            && !$request->routeIs('suscripcion.*')
            && !$request->routeIs('logout')
        ) {
            return redirect()->route('suscripcion.show')
                ->with('error', 'Tu periodo de prueba ha finalizado o tu suscripción requiere renovación.');
        }

        return $next($request);
    }
}

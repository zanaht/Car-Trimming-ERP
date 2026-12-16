<?php

namespace App\Http\Controllers;

use App\Models\Empresa;
use App\Models\Foto;
use App\Models\SolicitudPresupuesto;
use App\Support\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

class PortalPublicoController extends Controller
{
    public function show(string $slug)
    {
        $empresa = $this->resolverTallerActivo($slug);

        $fotos = Foto::forEmpresa($empresa->id)
            ->where('es_publica', true)
            ->where(function ($query) {
                $query->whereNull('tipo')->orWhere('tipo', '!=', 'despues');
            })
            ->with(['despues' => fn ($q) => $q->withoutGlobalScope('empresa')])
            ->latest()
            ->get();

        return view('content.portal.show', compact('empresa', 'fotos'));
    }

    public function solicitarPresupuesto(Request $request, string $slug)
    {
        $empresa = $this->resolverTallerActivo($slug);

        // Honeypot anti-bots
        if ($request->filled('website')) {
            return back()->with('success', '¡Solicitud enviada! Te contactaremos lo antes posible.');
        }

        $throttleKey = 'portal-lead:' . $empresa->id . '|' . $request->ip();
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            return back()->withErrors([
                'descripcion' => "Has enviado varias solicitudes seguidas. Inténtalo de nuevo en {$seconds} segundos.",
            ])->withInput();
        }

        $datos = $request->validate([
            'nombre_contacto' => 'required|string|max:150',
            'telefono' => 'required|string|max:30',
            'correo' => 'nullable|email|max:255',
            'vehiculo_texto' => 'required|string|max:150',
            'servicio_solicitado' => 'required|in:' . implode(',', array_keys(SolicitudPresupuesto::SERVICIOS)),
            'descripcion' => 'required|string|max:2000',
        ]);

        RateLimiter::hit($throttleKey, 600);

        TenantContext::runAs($empresa, function () use ($datos) {
            SolicitudPresupuesto::create([
                'nombre_contacto' => $datos['nombre_contacto'],
                'telefono' => $datos['telefono'],
                'correo' => $datos['correo'] ?? null,
                'canal_origen' => 'web',
                'vehiculo_texto' => $datos['vehiculo_texto'],
                'servicio_solicitado' => $datos['servicio_solicitado'],
                'descripcion' => $datos['descripcion'],
                'etapa' => 'nuevo',
            ]);
        });

        return back()->with('success', "¡Solicitud recibida! El equipo de {$empresa->nombre} te contactará pronto.");
    }

    private function resolverTallerActivo(string $slug): Empresa
    {
        $empresa = Empresa::where('slug', $slug)->firstOrFail();

        if (!$empresa->suscripcionVigente()) {
            abort(404);
        }

        return $empresa;
    }
}

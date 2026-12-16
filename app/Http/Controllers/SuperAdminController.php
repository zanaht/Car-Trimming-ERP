<?php

namespace App\Http\Controllers;

use App\Models\Empresa;
use App\Models\User;
use Illuminate\Http\Request;

class SuperAdminController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->get('search');
        $estado = $request->get('estado');
        $plans = config('saas.plans', []);

        $talleres = Empresa::withCount(['users', 'clientes', 'encargos'])
            ->when($estado, function ($query, $estado) {
                $query->where('estado_suscripcion', $estado);
            })
            ->when($search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('nombre', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('nif', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(15);

        $todas = Empresa::all();
        $mrrEstimado = $todas
            ->where('activo', true)
            ->where('estado_suscripcion', 'active')
            ->sum(fn (Empresa $e) => (float) ($plans[$e->plan]['precio_mensual'] ?? 0));

        $kpis = [
            'total_talleres' => $todas->count(),
            'activos' => $todas->where('activo', true)->where('estado_suscripcion', 'active')->count(),
            'en_prueba' => $todas->where('activo', true)->where('estado_suscripcion', 'trial')->count(),
            'suspendidos' => $todas->filter(fn (Empresa $e) => !$e->activo || in_array($e->estado_suscripcion, ['suspended', 'pending'], true))->count(),
            'total_usuarios' => User::count(),
            'mrr' => $mrrEstimado,
        ];

        return view('content.superadmin.talleres', compact('talleres', 'kpis', 'plans', 'search', 'estado'));
    }

    public function updateEmpresa(Request $request, Empresa $empresa)
    {
        $planKeys = implode(',', array_keys(config('saas.plans', [])));

        $datos = $request->validate([
            'plan' => "required|in:{$planKeys}",
            'estado_suscripcion' => 'required|in:trial,active,past_due,suspended,pending,canceled',
            'trial_ends_at' => 'nullable|date',
            'activo' => 'required|boolean',
        ]);

        if ((int) $empresa->id === (int) auth()->user()->empresa_id && !$datos['activo']) {
            return back()->with('error', 'No puedes desactivar tu propio taller mientras operas como SuperAdmin.');
        }

        $empresa->update([
            'plan' => $datos['plan'],
            'estado_suscripcion' => $datos['estado_suscripcion'],
            'trial_ends_at' => $datos['trial_ends_at'] ?? $empresa->trial_ends_at,
            'activo' => (bool) $datos['activo'],
        ]);

        return back()->with('success', "Taller «{$empresa->nombre}» actualizado.");
    }

    public function toggleActivo(Empresa $empresa)
    {
        if ((int) $empresa->id === (int) auth()->user()->empresa_id && $empresa->activo) {
            return back()->with('error', 'No puedes suspender tu propio taller.');
        }

        $nuevoActivo = !$empresa->activo;
        $nuevoEstado = $empresa->estado_suscripcion;

        if ($nuevoActivo && $empresa->estado_suscripcion === 'pending') {
            $nuevoEstado = 'trial';
        } elseif ($nuevoActivo && $empresa->estado_suscripcion === 'suspended') {
            $nuevoEstado = 'active';
        } elseif (!$nuevoActivo) {
            $nuevoEstado = 'suspended';
        }

        $empresa->update([
            'activo' => $nuevoActivo,
            'estado_suscripcion' => $nuevoEstado,
            'trial_ends_at' => $nuevoActivo && $nuevoEstado === 'trial' && !$empresa->trial_ends_at
                ? now()->addDays(config('saas.trial_days', 14))
                : $empresa->trial_ends_at,
        ]);

        return back()->with('success', $nuevoActivo ? "Taller «{$empresa->nombre}» activado." : "Taller «{$empresa->nombre}» suspendido.");
    }

    public function extenderPrueba(Empresa $empresa)
    {
        $base = $empresa->trial_ends_at && $empresa->trial_ends_at->isFuture()
            ? $empresa->trial_ends_at
            : now();

        $empresa->update([
            'activo' => true,
            'estado_suscripcion' => 'trial',
            'trial_ends_at' => $base->copy()->addDays(14),
        ]);

        return back()->with('success', "Prueba ampliada 14 días para «{$empresa->nombre}».");
    }
}

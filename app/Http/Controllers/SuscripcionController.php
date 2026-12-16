<?php

namespace App\Http\Controllers;

class SuscripcionController extends Controller
{
    public function show()
    {
        $empresa = auth()->user()->empresa;
        abort_if(!$empresa, 404);

        $plans = config('saas.plans', []);
        $planActual = $empresa->planConfig();
        $usuariosActuales = $empresa->users()->count();
        $maxUsuarios = $empresa->maxUsuarios();

        return view('content.empresa.suscripcion', compact(
            'empresa',
            'plans',
            'planActual',
            'usuariosActuales',
            'maxUsuarios'
        ));
    }
}

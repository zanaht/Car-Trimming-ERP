<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class EmpresaController extends Controller
{
    public function edit()
    {
        $empresa = auth()->user()->empresa;
        abort_if(!$empresa, 404);

        $this->authorize('update', $empresa);

        return view('content.empresa.edit', compact('empresa'));
    }

    public function update(Request $request)
    {
        $empresa = auth()->user()->empresa;
        abort_if(!$empresa, 404);

        $this->authorize('update', $empresa);

        $datos = $request->validate([
            'nombre' => 'required|string|max:255',
            'nif' => 'nullable|string|max:30',
            'email' => 'nullable|email|max:255',
            'telefono' => 'nullable|string|max:30',
            'direccion' => 'nullable|string|max:255',
            'ciudad' => 'nullable|string|max:100',
            'codigo_postal' => 'nullable|string|max:20',
            'moneda' => 'required|in:EUR,USD,GBP',
            'iva_defecto' => 'required|numeric|min:0|max:50',
            'serie_factura' => 'required|string|max:10|alpha_num',
            'siguiente_numero_factura' => 'required|integer|min:1',
        ]);

        $datos['serie_factura'] = strtoupper($datos['serie_factura']);

        $empresa->update($datos);

        return back()->with('success', 'Configuración del taller actualizada correctamente.');
    }
}

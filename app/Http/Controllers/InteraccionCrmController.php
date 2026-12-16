<?php

namespace App\Http\Controllers;

use App\Models\InteraccionCrm;
use Illuminate\Http\Request;

class InteraccionCrmController extends Controller
{
    public function store(Request $request)
    {
        $this->authorize('create', InteraccionCrm::class);

        $datos = $request->validate([
            'cliente_id' => ['nullable', 'required_without:solicitud_id', $this->tenantExists('clientes')],
            'solicitud_id' => ['nullable', 'required_without:cliente_id', $this->tenantExists('solicitudes_presupuesto')],
            'tipo' => 'required|in:nota,llamada,whatsapp,email,reunion',
            'resumen' => 'required|string|max:2000',
            'fecha_recordatorio' => 'nullable|date',
        ]);

        InteraccionCrm::create([
            'cliente_id' => $datos['cliente_id'] ?? null,
            'solicitud_id' => $datos['solicitud_id'] ?? null,
            'user_id' => auth()->id(),
            'tipo' => $datos['tipo'],
            'resumen' => $datos['resumen'],
            'fecha_recordatorio' => $datos['fecha_recordatorio'] ?? null,
            'completada' => false,
        ]);

        return back()->with('success', 'Seguimiento CRM registrado.');
    }

    public function toggleCompletada(InteraccionCrm $interaccion)
    {
        $this->authorize('update', $interaccion);

        $interaccion->update([
            'completada' => !$interaccion->completada,
        ]);

        return back()->with('success', 'Recordatorio actualizado.');
    }

    public function destroy(InteraccionCrm $interaccion)
    {
        $this->authorize('delete', $interaccion);

        $interaccion->delete();

        return back()->with('success', 'Interacción eliminada.');
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use App\Models\Encargo;
use App\Models\Presupuesto;
use App\Models\SolicitudPresupuesto;
use App\Models\Vehiculo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SolicitudPresupuestoController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', SolicitudPresupuesto::class);

        $etapa = $request->get('etapa');
        $search = $request->get('search');

        $solicitudes = SolicitudPresupuesto::with(['cliente', 'asignado', 'encargo'])
            ->when($etapa && array_key_exists($etapa, SolicitudPresupuesto::ETAPAS), function ($query) use ($etapa) {
                $query->where('etapa', $etapa);
            })
            ->when($search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('nombre_contacto', 'like', "%{$search}%")
                        ->orWhere('telefono', 'like', "%{$search}%")
                        ->orWhere('vehiculo_texto', 'like', "%{$search}%")
                        ->orWhere('descripcion', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(15);

        $conteosPorEtapa = SolicitudPresupuesto::selectRaw('etapa, COUNT(*) as total, COALESCE(SUM(importe_estimado), 0) as valor')
            ->groupBy('etapa')
            ->get()
            ->keyBy('etapa');

        $seguimientosHoy = SolicitudPresupuesto::whereDate('fecha_proximo_seguimiento', '<=', now()->toDateString())
            ->whereNotIn('etapa', ['ganado', 'perdido'])
            ->count();

        $clientes = Cliente::orderBy('nombre')->get();

        return view('content.crm.solicitudes.index', compact(
            'solicitudes',
            'conteosPorEtapa',
            'seguimientosHoy',
            'clientes',
            'etapa',
            'search'
        ));
    }

    public function store(Request $request)
    {
        $this->authorize('create', SolicitudPresupuesto::class);

        $datos = $request->validate([
            'cliente_id' => ['nullable', $this->tenantExists('clientes')],
            'nombre_contacto' => 'required|string|max:150',
            'telefono' => 'nullable|string|max:30',
            'correo' => 'nullable|email|max:255',
            'canal_origen' => 'required|in:' . implode(',', array_keys(SolicitudPresupuesto::CANALES)),
            'vehiculo_texto' => 'nullable|string|max:150',
            'servicio_solicitado' => 'required|in:' . implode(',', array_keys(SolicitudPresupuesto::SERVICIOS)),
            'descripcion' => 'required|string|max:3000',
            'importe_estimado' => 'nullable|numeric|min:0',
            'fecha_proximo_seguimiento' => 'nullable|date',
        ]);

        $solicitud = SolicitudPresupuesto::create([
            ...$datos,
            'asignado_a' => auth()->id(),
            'etapa' => 'nuevo',
        ]);

        return redirect()->route('solicitudes.show', $solicitud->id)
            ->with('success', 'Solicitud de presupuesto registrada en el CRM.');
    }

    public function show(SolicitudPresupuesto $solicitud)
    {
        $this->authorize('view', $solicitud);

        $solicitud->load(['cliente', 'asignado', 'encargo.vehiculo', 'interacciones.autor']);

        return view('content.crm.solicitudes.show', compact('solicitud'));
    }

    public function updateEtapa(Request $request, SolicitudPresupuesto $solicitud)
    {
        $this->authorize('update', $solicitud);

        $datos = $request->validate([
            'etapa' => 'required|in:' . implode(',', array_keys(SolicitudPresupuesto::ETAPAS)),
            'motivo_perdida' => 'nullable|string|max:255',
            'fecha_proximo_seguimiento' => 'nullable|date',
            'importe_estimado' => 'nullable|numeric|min:0',
        ]);

        $solicitud->update([
            'etapa' => $datos['etapa'],
            'motivo_perdida' => $datos['etapa'] === 'perdido' ? ($datos['motivo_perdida'] ?? null) : null,
            'fecha_proximo_seguimiento' => $datos['fecha_proximo_seguimiento'] ?? $solicitud->fecha_proximo_seguimiento,
            'importe_estimado' => $datos['importe_estimado'] ?? $solicitud->importe_estimado,
        ]);

        return back()->with('success', 'Estado del lead actualizado.');
    }

    public function convertirAEncargo(Request $request, SolicitudPresupuesto $solicitud)
    {
        $this->authorize('update', $solicitud);

        if ($solicitud->encargo_id) {
            return redirect()->route('encargos.show', $solicitud->encargo_id)
                ->with('info', 'Esta solicitud ya fue convertida en un encargo.');
        }

        $datos = $request->validate([
            'marca' => 'required|string|max:50',
            'modelo' => 'required|string|max:50',
            'matricula' => ['required', 'string', 'max:15', 'regex:/^[A-Za-z0-9\s\-]+$/'],
            'precio_estimado' => 'nullable|numeric|min:0',
        ]);

        $encargo = DB::transaction(function () use ($solicitud, $datos) {
            $cliente = $solicitud->cliente;

            if (!$cliente && $solicitud->telefono) {
                $cliente = Cliente::where('telefono', $solicitud->telefono)->first();
            }

            if (!$cliente) {
                $partes = preg_split('/\s+/', trim($solicitud->nombre_contacto), 2);
                $cliente = Cliente::create([
                    'tipo_cliente' => $solicitud->canal_origen === 'concesionario' ? 'concesionario' : 'particular',
                    'nombre' => $partes[0] ?? $solicitud->nombre_contacto,
                    'apellido' => $partes[1] ?? null,
                    'telefono' => $solicitud->telefono ?: 'Sin teléfono',
                    'correo' => $solicitud->correo,
                    'origen' => $solicitud->canal_origen,
                ]);
            }

            $matricula = strtoupper(trim(preg_replace('/\s+/', ' ', $datos['matricula'])));

            $vehiculo = Vehiculo::firstOrCreate(
                [
                    'cliente_id' => $cliente->id,
                    'matricula' => $matricula,
                ],
                [
                    'marca' => trim($datos['marca']),
                    'modelo' => trim($datos['modelo']),
                ]
            );

            $encargo = Encargo::create([
                'vehiculo_id' => $vehiculo->id,
                'descripcion' => $solicitud->descripcion,
                'estado' => 'En Revision',
                'fecha_entrada' => now(),
                'notas_internas' => 'Convertido desde Solicitud CRM #' . $solicitud->id,
            ]);

            $importe = $datos['precio_estimado'] ?? $solicitud->importe_estimado;
            if ($importe !== null && (float) $importe > 0) {
                Presupuesto::create([
                    'encargo_id' => $encargo->id,
                    'estimacion_inicial' => $importe,
                    'precio_materiales' => $importe,
                    'precio_horas' => 0,
                    'total' => $importe,
                    'aceptado' => false,
                    'notas' => 'Estimación inicial desde solicitud CRM',
                ]);
            }

            $solicitud->update([
                'cliente_id' => $cliente->id,
                'encargo_id' => $encargo->id,
                'etapa' => 'ganado',
            ]);

            return $encargo;
        });

        return redirect()->route('encargos.show', $encargo->id)
            ->with('success', '¡Lead convertido! Cliente, vehículo y encargo creados en el taller.');
    }

    public function destroy(SolicitudPresupuesto $solicitud)
    {
        $this->authorize('delete', $solicitud);

        $solicitud->delete();

        return redirect()->route('solicitudes.index')
            ->with('success', 'Solicitud eliminada.');
    }
}

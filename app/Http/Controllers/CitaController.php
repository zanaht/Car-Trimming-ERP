<?php

namespace App\Http\Controllers;

use App\Models\Cita;
use App\Models\Encargo;
use Illuminate\Http\Request;
use Carbon\Carbon;

class CitaController extends Controller
{
    // Carga la vista del calendario central
    public function showCalendar()
    {
        return view('content.citas.calendario');
    }

    // Devuelve todos los eventos (revisiones y entregas) para el calendario JS
    public function getEvents()
    {
        $eventos = [];

        // 1. Citas de revisión (trabajos nuevos)
        $revisiones = Encargo::with('vehiculo.cliente')
            ->whereNotNull('cita_revision')
            ->whereNotIn('estado', ['Cancelado', 'Entregado'])
            ->get();
            
        foreach ($revisiones as $rev) {
            $eventos[] = [
                'title' => "Revisión: " . $rev->vehiculo->marca . " (" . $rev->vehiculo->cliente->nombre . ")",
                'start' => $rev->cita_revision . 'T' . ($rev->hora_cita ?? '08:00:00'),
                'color' => '#696cff', // Azul Materio
                'url' => route('encargos.recepcion')
            ];
        }

        // 2. Entregas previstas (producción)
        $entregas = Encargo::with('vehiculo.cliente')
            ->whereNotNull('cita_recogida')
            ->whereNotIn('estado', ['Cancelado', 'Entregado'])
            ->get();
            
        foreach ($entregas as $ent) {
            $eventos[] = [
                'title' => "ENTREGA: " . $ent->vehiculo->marca,
                'start' => $ent->cita_recogida,
                'color' => '#71dd37', // Verde Success
                'allDay' => true,
                'url' => route('encargos.produccion')
            ];
        }

        return response()->json($eventos);
    }

    // Comprueba qué horas están pilladas para un día concreto
    public function checkAvailability(Request $request)
    {
        $fecha = $request->get('date');
        if (!$fecha) return response()->json([]);

        $ocupadas = [];

        // Buscamos recepciones en encargos
        $encargos = Encargo::with('vehiculo.cliente')
            ->whereDate('cita_revision', $fecha)
            ->whereNotIn('estado', ['Cancelado', 'Entregado'])
            ->get();

        foreach ($encargos as $enc) {
            if ($enc->hora_cita) {
                $ocupadas[] = [
                    'hora' => substr($enc->hora_cita, 0, 5),
                    'cliente' => $enc->vehiculo->cliente->nombre ?? 'S/N',
                    'tipo' => 'recepcion'
                ];
            }
        }

        // Buscamos trabajos en la tabla de citas
        $citas = Cita::with('encargo.vehiculo.cliente')
            ->whereDate('fecha', $fecha)
            ->get();

        foreach ($citas as $c) {
            if ($c->hora) {
                $ocupadas[] = [
                    'hora' => substr($c->hora, 0, 5),
                    'cliente' => $c->encargo->vehiculo->cliente->nombre ?? 'S/N',
                    'tipo' => 'produccion'
                ];
            }
        }

        // Ordenamos por hora para que salga bonito
        usort($ocupadas, fn($a, $b) => strcmp($a['hora'], $b['hora']));

        return response()->json($ocupadas);
    }

    // Listado simple de la agenda
    public function index()
    {
        $this->authorize('viewAny', Cita::class);

        $citas = Cita::with('encargo.vehiculo.cliente')
            ->orderBy('fecha')
            ->orderBy('hora')
            ->get();  

        return view('content.citas.index', compact('citas'));
    }

    public function create()
    {
        $this->authorize('create', Cita::class);

        $encargos = Encargo::with('vehiculo.cliente')->get();
        return view('content.citas.create', compact('encargos'));
    }

    public function store(Request $request)
    {
        $this->authorize('create', Cita::class);

        $datos = $this->validarCita($request);
        Cita::create($datos);
        return redirect()->route('citas.index')->with('success', 'Cita guardada.');
    }

    public function edit($id)
    {
        $cita = Cita::findOrFail($id);
        $this->authorize('update', $cita);

        $encargos = Encargo::with('vehiculo.cliente')->get();
        return view('content.citas.edit', compact('cita', 'encargos'));
    }

    public function update(Request $request, $id)
    {
        $cita = Cita::findOrFail($id);
        $this->authorize('update', $cita);

        $datos = $this->validarCita($request);
        $cita->update($datos);
        return redirect()->route('citas.index')->with('success', 'Cita actualizada.');
    }

    public function destroy($id)
    {
        $cita = Cita::findOrFail($id);
        $this->authorize('delete', $cita);

        $cita->delete();
        return redirect()->route('citas.index')->with('success', 'Cita eliminada.');
    }

    private function validarCita(Request $request): array
    {
        return $request->validate([
            'encargo_id' => ['required', $this->tenantExists('encargos')],
            'fecha' => 'required|date',
            'hora' => 'required|string|max:10',
            'tipo' => 'nullable|string|max:50',
            'notas' => 'nullable|string|max:1000',
        ]);
    }

    // Saca los días del MES solicitado que tienen cita (para pintar puntos en el mini-calendario)
    public function getMonthlyAvailability(Request $request)
    {
        $month = $request->get('month'); // Formato: 'YYYY-MM-DD' (primer día del mes)
        
        if ($month) {
            $inicio = Carbon::parse($month)->startOfMonth();
            $fin    = Carbon::parse($month)->endOfMonth();
        } else {
            $inicio = Carbon::now()->startOfMonth();
            $fin    = Carbon::now()->endOfMonth();
        }

        $fechasRevision = Encargo::whereNotNull('cita_revision')
            ->whereNotIn('estado', ['Cancelado', 'Entregado'])
            ->whereBetween('cita_revision', [$inicio->toDateString(), $fin->toDateString()])
            ->pluck('cita_revision')
            ->map(fn($d) => Carbon::parse($d)->format('Y-m-d'))
            ->toArray();

        $fechasCitas = Cita::whereBetween('fecha', [$inicio->toDateString(), $fin->toDateString()])
            ->pluck('fecha')
            ->map(fn($d) => Carbon::parse($d)->format('Y-m-d'))
            ->toArray();

        return response()->json(array_values(array_unique(array_merge($fechasRevision, $fechasCitas))));
    }
}
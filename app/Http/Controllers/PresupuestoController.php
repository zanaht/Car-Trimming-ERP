<?php

namespace App\Http\Controllers;

use App\Models\Encargo;
use App\Models\LineaPresupuesto;
use App\Models\Material;
use App\Models\Presupuesto;
use App\Services\DocumentoEconomicoService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PresupuestoController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', Presupuesto::class);

        $search = $request->get('search');
        $presupuestos = Presupuesto::with('encargo.vehiculo.cliente')
            ->when($search, function ($query, $search) {
                return $query->where(function ($outer) use ($search) {
                    $outer->where('numero', 'like', "%{$search}%")
                        ->orWhereHas('encargo.vehiculo.cliente', function ($q) use ($search) {
                            $q->where('nombre', 'like', "%{$search}%")
                                ->orWhere('apellido', 'like', "%{$search}%")
                                ->orWhere('razon_social', 'like', "%{$search}%");
                        });
                });
            })
            ->latest()
            ->paginate(15);

        return view('content.presupuestos.index', compact('presupuestos', 'search'));
    }

    public function create(Request $request)
    {
        $this->authorize('create', Presupuesto::class);

        $encargos = Encargo::with('vehiculo.cliente')->get();
        $encargoSeleccionado = null;

        if ($request->has('encargo_id')) {
            $encargoSeleccionado = Encargo::with('vehiculo.cliente')->find($request->encargo_id);
        }

        $materiales = Material::orderBy('nombre')->get();
        $ivaDefecto = (float) (auth()->user()->empresa?->iva_defecto ?? 21.00);

        return view('content.presupuestos.create', compact(
            'encargos',
            'encargoSeleccionado',
            'materiales',
            'ivaDefecto'
        ));
    }

    public function store(Request $request, DocumentoEconomicoService $economicoService)
    {
        $this->authorize('create', Presupuesto::class);

        $datos = $request->validate([
            'encargo_id' => ['required', $this->tenantExists('encargos')],
            'precio_materiales' => 'nullable|numeric|min:0',
            'precio_horas' => 'nullable|numeric|min:0',
            'iva_porcentaje' => 'nullable|numeric|min:0|max:50',
            'valido_hasta' => 'nullable|date',
            'notas' => 'nullable|string|max:2000',
            'lineas' => 'nullable|array',
            'lineas.*.concepto' => 'nullable|string|max:255',
            'lineas.*.tipo' => 'nullable|in:material,mano_obra,servicio',
            'lineas.*.material_id' => ['nullable', $this->tenantExists('materiales')],
            'lineas.*.cantidad' => 'nullable|numeric|min:0',
            'lineas.*.precio_unitario' => 'nullable|numeric|min:0',
            'lineas.*.descuento' => 'nullable|numeric|min:0|max:100',
            'lineas.*.iva_porcentaje' => 'nullable|numeric|min:0|max:50',
        ]);

        $empresa = auth()->user()->empresa;
        $ivaDefecto = (float) ($datos['iva_porcentaje'] ?? $empresa?->iva_defecto ?? 21.00);
        $calculo = $economicoService->calcularLineas($datos['lineas'] ?? [], $ivaDefecto);

        $aceptado = $request->has('aceptado');

        DB::transaction(function () use ($request, $datos, $calculo, $ivaDefecto, $aceptado, $empresa, $economicoService) {
            if (!empty($calculo['lineas'])) {
                $precioMateriales = $calculo['precio_materiales'];
                $precioHoras = $calculo['precio_horas'];
                $subtotal = $calculo['subtotal'];
                $ivaTotal = $calculo['iva_total'];
                $total = $calculo['total'];
            } else {
                $precioMateriales = (float) ($datos['precio_materiales'] ?? 0);
                $precioHoras = (float) ($datos['precio_horas'] ?? 0);
                $total = round($precioMateriales + $precioHoras, 2);
                $subtotal = round($total / (1 + ($ivaDefecto / 100)), 2);
                $ivaTotal = round($total - $subtotal, 2);
            }

            $existente = Presupuesto::where('encargo_id', $datos['encargo_id'])->first();
            $numero = $existente?->numero ?: $economicoService->siguienteNumeroPresupuesto($empresa->id);

            $presupuesto = Presupuesto::updateOrCreate(
                ['encargo_id' => $datos['encargo_id']],
                [
                    'numero' => $numero,
                    'precio_materiales' => $precioMateriales,
                    'precio_horas' => $precioHoras,
                    'iva_porcentaje' => $ivaDefecto,
                    'subtotal' => $subtotal,
                    'iva_total' => $ivaTotal,
                    'total' => $total,
                    'aceptado' => $aceptado,
                    'valido_hasta' => $datos['valido_hasta'] ?? now()->addDays(30)->toDateString(),
                    'notas' => $datos['notas'] ?? $existente?->notas,
                ]
            );

            if (!empty($calculo['lineas'])) {
                $presupuesto->lineas()->delete();
                foreach ($calculo['lineas'] as $linea) {
                    LineaPresupuesto::create([
                        ...$linea,
                        'presupuesto_id' => $presupuesto->id,
                    ]);
                }
            }

            $encargo = Encargo::find($datos['encargo_id']);
            $yaAvanzado = in_array($encargo->estado, [
                'Presupuesto Enviado',
                'Pendiente Inicio',
                'En Produccion',
                'Esperando Recogida',
                'Entregado',
                'Cancelado',
            ], true);

            if ($aceptado && !$yaAvanzado) {
                $encargo->estado = 'Pendiente Inicio';
                $encargo->save();
            } elseif (!$yaAvanzado) {
                $encargo->estado = 'Presupuesto Enviado';
                $encargo->save();
            }
        });

        return redirect()->route('encargos.recepcion')->with('success', 'Presupuesto guardado y enviado al cliente');
    }

    public function edit($id)
    {
        $presupuesto = Presupuesto::with(['encargo.vehiculo.cliente', 'lineas'])->findOrFail($id);
        $this->authorize('update', $presupuesto);

        $encargos = Encargo::with('vehiculo.cliente')->get();
        $materiales = Material::orderBy('nombre')->get();
        $ivaDefecto = (float) ($presupuesto->iva_porcentaje ?: auth()->user()->empresa?->iva_defecto ?? 21.00);

        return view('content.presupuestos.edit', compact('presupuesto', 'encargos', 'materiales', 'ivaDefecto'));
    }

    public function update(Request $request, $id, DocumentoEconomicoService $economicoService)
    {
        $presupuesto = Presupuesto::findOrFail($id);
        $this->authorize('update', $presupuesto);

        $datos = $request->validate([
            'precio_materiales' => 'nullable|numeric|min:0',
            'precio_horas' => 'nullable|numeric|min:0',
            'iva_porcentaje' => 'nullable|numeric|min:0|max:50',
            'valido_hasta' => 'nullable|date',
            'notas' => 'nullable|string|max:2000',
            'lineas' => 'nullable|array',
            'lineas.*.concepto' => 'nullable|string|max:255',
            'lineas.*.tipo' => 'nullable|in:material,mano_obra,servicio',
            'lineas.*.material_id' => ['nullable', $this->tenantExists('materiales')],
            'lineas.*.cantidad' => 'nullable|numeric|min:0',
            'lineas.*.precio_unitario' => 'nullable|numeric|min:0',
            'lineas.*.descuento' => 'nullable|numeric|min:0|max:100',
            'lineas.*.iva_porcentaje' => 'nullable|numeric|min:0|max:50',
        ]);

        $ivaDefecto = (float) ($datos['iva_porcentaje'] ?? $presupuesto->iva_porcentaje ?: auth()->user()->empresa?->iva_defecto ?? 21.00);
        $calculo = $economicoService->calcularLineas($datos['lineas'] ?? [], $ivaDefecto);

        $aceptadoAnterior = $presupuesto->aceptado;
        $aceptadoNuevo = $request->has('aceptado');

        DB::transaction(function () use ($presupuesto, $datos, $calculo, $ivaDefecto, $aceptadoNuevo) {
            if (!empty($calculo['lineas'])) {
                $precioMateriales = $calculo['precio_materiales'];
                $precioHoras = $calculo['precio_horas'];
                $subtotal = $calculo['subtotal'];
                $ivaTotal = $calculo['iva_total'];
                $total = $calculo['total'];

                $presupuesto->lineas()->delete();
                foreach ($calculo['lineas'] as $linea) {
                    LineaPresupuesto::create([
                        ...$linea,
                        'presupuesto_id' => $presupuesto->id,
                    ]);
                }
            } else {
                $precioMateriales = (float) ($datos['precio_materiales'] ?? $presupuesto->precio_materiales);
                $precioHoras = (float) ($datos['precio_horas'] ?? $presupuesto->precio_horas);
                $total = round($precioMateriales + $precioHoras, 2);
                $subtotal = round($total / (1 + ($ivaDefecto / 100)), 2);
                $ivaTotal = round($total - $subtotal, 2);
            }

            $presupuesto->update([
                'precio_materiales' => $precioMateriales,
                'precio_horas' => $precioHoras,
                'iva_porcentaje' => $ivaDefecto,
                'subtotal' => $subtotal,
                'iva_total' => $ivaTotal,
                'total' => $total,
                'aceptado' => $aceptadoNuevo,
                'valido_hasta' => $datos['valido_hasta'] ?? $presupuesto->valido_hasta,
                'notas' => $datos['notas'] ?? $presupuesto->notas,
            ]);
        });

        $encargo = $presupuesto->encargo;

        if ($aceptadoNuevo && !$aceptadoAnterior) {
            $encargo->estado = 'Pendiente Inicio';
            $encargo->save();

            return redirect()->route('encargos.produccion')
                ->with('success', '¡Presupuesto ACEPTADO! El trabajo ha pasado al TABLERO DE PRODUCCIÓN.');
        } elseif (!$aceptadoNuevo && $aceptadoAnterior) {
            $encargo->estado = 'Presupuesto Enviado';
            $encargo->save();

            return redirect()->route('encargos.recepcion')
                ->with('warning', 'Presupuesto marcado como no aceptado.');
        }

        return redirect()->route('presupuestos.index')
            ->with('success', 'Presupuesto actualizado correctamente.');
    }

    public function destroy($id)
    {
        $presupuesto = Presupuesto::findOrFail($id);
        $this->authorize('delete', $presupuesto);

        $presupuesto->delete();

        return redirect()->back()->with('success', 'Presupuesto eliminado.');
    }

    public function quickUpdate(Request $request, $id)
    {
        $presupuesto = Presupuesto::findOrFail($id);
        $this->authorize('update', $presupuesto);

        $datos = $request->validate([
            'total' => 'required|numeric|min:0',
            'nota_adicional' => 'nullable|string|max:500',
        ]);

        $totalNuevo = $datos['total'];
        $ivaDefecto = (float) ($presupuesto->iva_porcentaje ?: auth()->user()->empresa?->iva_defecto ?? 21.00);
        $subtotal = round($totalNuevo / (1 + ($ivaDefecto / 100)), 2);
        $ivaTotal = round($totalNuevo - $subtotal, 2);

        $nota = 'Actualizado tras revisión presencial. ';
        if ($presupuesto->estimacion_inicial) {
            $nota .= "Original telefónica: {$presupuesto->estimacion_inicial}€. ";
        }
        if (!empty($datos['nota_adicional'])) {
            $nota .= $datos['nota_adicional'];
        }

        $presupuesto->update([
            'precio_materiales' => $totalNuevo,
            'precio_horas' => 0,
            'iva_porcentaje' => $ivaDefecto,
            'subtotal' => $subtotal,
            'iva_total' => $ivaTotal,
            'total' => $totalNuevo,
            'notas' => $nota,
        ]);

        return response()->json(['success' => true, 'message' => 'Presupuesto actualizado correctamente tras revisión.']);
    }

    public function imprimir($id)
    {
        $presupuesto = Presupuesto::with([
            'empresa',
            'lineas.material',
            'encargo.vehiculo.cliente',
            'encargo.usos_materiales.material',
        ])->findOrFail($id);

        $this->authorize('view', $presupuesto);

        return view('content.presupuestos.pdf', compact('presupuesto'));
    }
}

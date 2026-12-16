<?php

namespace App\Http\Controllers;

use App\Models\Encargo;
use App\Models\Factura;
use App\Models\LineaFactura;
use App\Models\Material;
use App\Models\PagoFactura;
use App\Services\DocumentoEconomicoService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FacturaController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', Factura::class);

        $search = $request->get('search');
        $estado = $request->get('estado');

        $facturas = Factura::with(['encargo.vehiculo.cliente', 'pagos'])
            ->when($estado && array_key_exists($estado, Factura::ESTADOS), function ($query) use ($estado) {
                $query->where('estado', $estado);
            })
            ->when($search, function ($query, $search) {
                return $query->where(function ($outer) use ($search) {
                    $outer->where('codigo', 'like', "%{$search}%")
                        ->orWhere('importe_total', 'like', "%{$search}%")
                        ->orWhereHas('encargo.vehiculo.cliente', function ($q) use ($search) {
                            $q->where('nombre', 'like', "%{$search}%")
                                ->orWhere('apellido', 'like', "%{$search}%")
                                ->orWhere('razon_social', 'like', "%{$search}%");
                        });
                });
            })
            ->latest()
            ->paginate(15);

        return view('content.facturas.index', compact('facturas', 'search', 'estado'));
    }

    public function create()
    {
        $this->authorize('create', Factura::class);

        $encargos = Encargo::with('vehiculo.cliente')->get();
        $materiales = Material::orderBy('nombre')->get();
        $ivaDefecto = (float) (auth()->user()->empresa?->iva_defecto ?? 21.00);

        return view('content.facturas.create', compact('encargos', 'materiales', 'ivaDefecto'));
    }

    public function store(Request $request, DocumentoEconomicoService $economicoService)
    {
        $this->authorize('create', Factura::class);

        $datos = $request->validate([
            'encargo_id' => ['required', $this->tenantExists('encargos')],
            'tipo' => 'nullable|in:ordinaria,proforma,rectificativa',
            'fecha_emision' => 'nullable|date',
            'fecha_vencimiento' => 'nullable|date',
            'importe_total' => 'nullable|numeric|min:0',
            'fecha_pago' => 'nullable|date',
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
        $ivaDefecto = (float) ($empresa?->iva_defecto ?? 21.00);
        $calculo = $economicoService->calcularLineas($datos['lineas'] ?? [], $ivaDefecto);

        if (empty($calculo['lineas']) && ($datos['importe_total'] ?? null) === null) {
            return back()->withErrors(['importe_total' => 'Debes añadir al menos una partida o un importe total.'])->withInput();
        }

        $factura = DB::transaction(function () use ($request, $datos, $calculo, $ivaDefecto, $empresa, $economicoService) {
            $numeracion = $economicoService->reservarNumeroFactura($empresa->id);

            if (!empty($calculo['lineas'])) {
                $subtotal = $calculo['subtotal'];
                $ivaTotal = $calculo['iva_total'];
                $total = $calculo['total'];
            } else {
                $total = round((float) ($datos['importe_total'] ?? 0), 2);
                $subtotal = round($total / (1 + ($ivaDefecto / 100)), 2);
                $ivaTotal = round($total - $subtotal, 2);
            }

            $pagadoAhora = $request->has('pagado');

            $factura = Factura::create([
                'encargo_id' => $datos['encargo_id'],
                'serie' => $numeracion['serie'],
                'numero' => $numeracion['numero'],
                'codigo' => $numeracion['codigo'],
                'tipo' => $datos['tipo'] ?? 'ordinaria',
                'fecha_emision' => $datos['fecha_emision'] ?? now()->toDateString(),
                'fecha_vencimiento' => $datos['fecha_vencimiento'] ?? now()->addDays(30)->toDateString(),
                'iva_porcentaje' => $ivaDefecto,
                'subtotal' => $subtotal,
                'iva_total' => $ivaTotal,
                'importe_total' => $total,
                'total_pagado' => 0,
                'pagado' => false,
                'estado' => 'pendiente',
                'notas' => $datos['notas'] ?? null,
            ]);

            foreach ($calculo['lineas'] as $linea) {
                LineaFactura::create([
                    ...$linea,
                    'factura_id' => $factura->id,
                ]);
            }

            if ($pagadoAhora && $total > 0) {
                $economicoService->registrarPago($factura, [
                    'importe' => $total,
                    'metodo' => 'efectivo',
                    'es_anticipo' => false,
                    'fecha_pago' => $datos['fecha_pago'] ?? now()->toDateString(),
                    'notas' => 'Cobro total al emitir factura',
                ]);
            }

            return $factura;
        });

        return redirect()->route('facturas.edit', $factura->id)
            ->with('success', "Factura {$factura->codigo_mostrado} emitida correctamente.");
    }

    public function edit($id)
    {
        $factura = Factura::with(['encargo.vehiculo.cliente', 'lineas', 'pagos.usuario'])->findOrFail($id);
        $this->authorize('update', $factura);

        $encargos = Encargo::all();
        $materiales = Material::orderBy('nombre')->get();
        $ivaDefecto = (float) ($factura->iva_porcentaje ?: auth()->user()->empresa?->iva_defecto ?? 21.00);

        return view('content.facturas.edit', compact('factura', 'encargos', 'materiales', 'ivaDefecto'));
    }

    public function update(Request $request, $id, DocumentoEconomicoService $economicoService)
    {
        $factura = Factura::findOrFail($id);
        $this->authorize('update', $factura);

        $datos = $request->validate([
            'tipo' => 'nullable|in:ordinaria,proforma,rectificativa',
            'fecha_emision' => 'nullable|date',
            'fecha_vencimiento' => 'nullable|date',
            'importe_total' => 'nullable|numeric|min:0',
            'fecha_pago' => 'nullable|date',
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

        $ivaDefecto = (float) ($factura->iva_porcentaje ?: auth()->user()->empresa?->iva_defecto ?? 21.00);
        $calculo = $economicoService->calcularLineas($datos['lineas'] ?? [], $ivaDefecto);

        DB::transaction(function () use ($request, $factura, $datos, $calculo, $ivaDefecto, $economicoService) {
            if (!empty($calculo['lineas'])) {
                $subtotal = $calculo['subtotal'];
                $ivaTotal = $calculo['iva_total'];
                $total = $calculo['total'];

                $factura->lineas()->delete();
                foreach ($calculo['lineas'] as $linea) {
                    LineaFactura::create([
                        ...$linea,
                        'factura_id' => $factura->id,
                    ]);
                }
            } else {
                $total = round((float) ($datos['importe_total'] ?? $factura->importe_total), 2);
                $subtotal = round($total / (1 + ($ivaDefecto / 100)), 2);
                $ivaTotal = round($total - $subtotal, 2);
            }

            $factura->update([
                'tipo' => $datos['tipo'] ?? $factura->tipo,
                'fecha_emision' => $datos['fecha_emision'] ?? $factura->fecha_emision,
                'fecha_vencimiento' => $datos['fecha_vencimiento'] ?? $factura->fecha_vencimiento,
                'subtotal' => $subtotal,
                'iva_total' => $ivaTotal,
                'importe_total' => $total,
                'notas' => $datos['notas'] ?? $factura->notas,
            ]);

            if ($factura->pagos()->exists()) {
                $economicoService->recalcularEstadoPagos($factura);
            } else {
                $pagado = $request->has('pagado');
                $factura->update([
                    'pagado' => $pagado,
                    'estado' => $pagado ? 'pagada' : 'pendiente',
                    'total_pagado' => $pagado ? $total : 0,
                    'fecha_pago' => $pagado ? ($datos['fecha_pago'] ?? now()->toDateString()) : null,
                ]);
            }
        });

        return redirect()->route('facturas.edit', $factura->id)->with('success', 'Factura actualizada.');
    }

    public function destroy($id)
    {
        $factura = Factura::findOrFail($id);
        $this->authorize('delete', $factura);

        $factura->delete();

        return redirect()->back()->with('success', 'Factura eliminada.');
    }

    public function imprimir($id)
    {
        $factura = Factura::with([
            'empresa',
            'lineas.material',
            'pagos',
            'encargo.vehiculo.cliente',
            'encargo.usos_materiales.material',
            'encargo.presupuesto',
        ])->findOrFail($id);

        $this->authorize('view', $factura);

        return view('content.facturas.pdf', compact('factura'));
    }

    public function marcarPagado($id, DocumentoEconomicoService $economicoService)
    {
        $factura = Factura::findOrFail($id);
        $this->authorize('update', $factura);

        $pendiente = $factura->pendiente_cobro;
        if ($pendiente > 0) {
            $economicoService->registrarPago($factura, [
                'importe' => $pendiente,
                'metodo' => 'efectivo',
                'es_anticipo' => false,
                'fecha_pago' => now()->toDateString(),
                'notas' => 'Liquidación total de factura',
            ]);
        } else {
            $factura->update([
                'pagado' => true,
                'estado' => 'pagada',
                'fecha_pago' => $factura->fecha_pago ?? now()->toDateString(),
            ]);
        }

        return back()->with('success', '¡Factura cobrada correctamente!');
    }

    public function registrarPago(Request $request, $id, DocumentoEconomicoService $economicoService)
    {
        $factura = Factura::findOrFail($id);
        $this->authorize('update', $factura);

        $datos = $request->validate([
            'importe' => 'required|numeric|min:0.01',
            'metodo' => 'required|in:' . implode(',', array_keys(PagoFactura::METODOS)),
            'fecha_pago' => 'required|date',
            'referencia' => 'nullable|string|max:100',
            'notas' => 'nullable|string|max:500',
        ]);

        $economicoService->registrarPago($factura, [
            ...$datos,
            'es_anticipo' => $request->boolean('es_anticipo'),
        ]);

        return back()->with('success', 'Cobro / anticipo registrado en la factura.');
    }

    public function eliminarPago(PagoFactura $pago, DocumentoEconomicoService $economicoService)
    {
        $this->authorize('delete', $pago);

        $factura = $pago->factura;
        DB::transaction(function () use ($pago, $factura, $economicoService) {
            $pago->delete();
            if ($factura) {
                $economicoService->recalcularEstadoPagos($factura);
            }
        });

        return back()->with('success', 'Pago eliminado y saldo recalculado.');
    }
}

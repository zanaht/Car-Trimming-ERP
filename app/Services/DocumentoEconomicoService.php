<?php

namespace App\Services;

use App\Models\Empresa;
use App\Models\Encargo;
use App\Models\Factura;
use App\Models\LineaFactura;
use App\Models\PagoFactura;
use App\Models\Presupuesto;
use Illuminate\Support\Facades\DB;

class DocumentoEconomicoService
{
    /**
     * Calcula subtotales, IVA y totales desde un array de líneas.
     *
     * @param  array<int, array<string, mixed>>  $lineasInput
     * @return array{
     *     lineas: array<int, array<string, mixed>>,
     *     subtotal: float,
     *     iva_total: float,
     *     total: float,
     *     precio_materiales: float,
     *     precio_horas: float
     * }
     */
    public function calcularLineas(array $lineasInput, float $ivaDefecto = 21.0): array
    {
        $lineas = [];
        $subtotal = 0.0;
        $ivaTotal = 0.0;
        $precioMateriales = 0.0;
        $precioHoras = 0.0;

        foreach ($lineasInput as $item) {
            $concepto = trim((string) ($item['concepto'] ?? ''));
            if ($concepto === '') {
                continue;
            }

            $tipo = in_array($item['tipo'] ?? 'servicio', ['material', 'mano_obra', 'servicio'], true)
                ? $item['tipo']
                : 'servicio';
            $cantidad = max(0, (float) ($item['cantidad'] ?? 1));
            $precioUnitario = max(0, (float) ($item['precio_unitario'] ?? 0));
            $descuento = min(100, max(0, (float) ($item['descuento'] ?? 0)));
            $ivaPorcentaje = min(50, max(0, (float) ($item['iva_porcentaje'] ?? $ivaDefecto)));

            $baseLinea = round($cantidad * $precioUnitario * (1 - ($descuento / 100)), 2);
            $ivaLinea = round($baseLinea * ($ivaPorcentaje / 100), 2);
            $totalLinea = round($baseLinea + $ivaLinea, 2);

            $subtotal += $baseLinea;
            $ivaTotal += $ivaLinea;

            if ($tipo === 'material') {
                $precioMateriales += $baseLinea;
            } else {
                $precioHoras += $baseLinea;
            }

            $lineas[] = [
                'material_id' => !empty($item['material_id']) ? (int) $item['material_id'] : null,
                'tipo' => $tipo,
                'concepto' => $concepto,
                'cantidad' => $cantidad,
                'precio_unitario' => $precioUnitario,
                'descuento' => $descuento,
                'iva_porcentaje' => $ivaPorcentaje,
                'total_linea' => $totalLinea,
            ];
        }

        return [
            'lineas' => $lineas,
            'subtotal' => round($subtotal, 2),
            'iva_total' => round($ivaTotal, 2),
            'total' => round($subtotal + $ivaTotal, 2),
            'precio_materiales' => round($precioMateriales, 2),
            'precio_horas' => round($precioHoras, 2),
        ];
    }

    public function siguienteNumeroPresupuesto(int $empresaId): string
    {
        $count = Presupuesto::withoutGlobalScope('empresa')
            ->where('empresa_id', $empresaId)
            ->count() + 1;

        return 'PRE-' . str_pad((string) $count, 5, '0', STR_PAD_LEFT);
    }

    /**
     * Genera la serie y número correlativo bloqueando la fila de la empresa.
     *
     * @return array{serie: string, numero: int, codigo: string}
     */
    public function reservarNumeroFactura(int $empresaId): array
    {
        $empresa = Empresa::lockForUpdate()->findOrFail($empresaId);
        $serie = strtoupper($empresa->serie_factura ?: 'F');
        $numero = max(1, (int) $empresa->siguiente_numero_factura);

        $empresa->siguiente_numero_factura = $numero + 1;
        $empresa->save();

        return [
            'serie' => $serie,
            'numero' => $numero,
            'codigo' => $serie . '-' . str_pad((string) $numero, 5, '0', STR_PAD_LEFT),
        ];
    }

    public function crearFacturaDesdeEncargo(Encargo $encargo): Factura
    {
        return DB::transaction(function () use ($encargo) {
            $existente = Factura::where('encargo_id', $encargo->id)->first();
            if ($existente) {
                return $existente;
            }

            $empresa = Empresa::findOrFail($encargo->empresa_id);
            $ivaDefecto = (float) $empresa->iva_defecto;
            $numeracion = $this->reservarNumeroFactura($empresa->id);

            $presupuesto = $encargo->presupuesto()->with('lineas')->first();
            $lineasParaCopiar = [];

            if ($presupuesto && $presupuesto->lineas->isNotEmpty()) {
                foreach ($presupuesto->lineas as $linea) {
                    $lineasParaCopiar[] = [
                        'material_id' => $linea->material_id,
                        'tipo' => $linea->tipo,
                        'concepto' => $linea->concepto,
                        'cantidad' => $linea->cantidad,
                        'precio_unitario' => $linea->precio_unitario,
                        'descuento' => $linea->descuento,
                        'iva_porcentaje' => $linea->iva_porcentaje,
                    ];
                }
                $calculo = $this->calcularLineas($lineasParaCopiar, $ivaDefecto);
            } elseif ($presupuesto) {
                $totalPresupuesto = (float) $presupuesto->total;
                $subtotal = round($totalPresupuesto / (1 + ($ivaDefecto / 100)), 2);
                $ivaTotal = round($totalPresupuesto - $subtotal, 2);
                $calculo = [
                    'lineas' => [[
                        'material_id' => null,
                        'tipo' => 'servicio',
                        'concepto' => $encargo->descripcion,
                        'cantidad' => 1,
                        'precio_unitario' => $subtotal,
                        'descuento' => 0,
                        'iva_porcentaje' => $ivaDefecto,
                        'total_linea' => $totalPresupuesto,
                    ]],
                    'subtotal' => $subtotal,
                    'iva_total' => $ivaTotal,
                    'total' => round($totalPresupuesto, 2),
                ];
            } else {
                $calculo = ['lineas' => [], 'subtotal' => 0, 'iva_total' => 0, 'total' => 0];
            }

            $factura = Factura::create([
                'encargo_id' => $encargo->id,
                'serie' => $numeracion['serie'],
                'numero' => $numeracion['numero'],
                'codigo' => $numeracion['codigo'],
                'tipo' => 'ordinaria',
                'fecha_emision' => now()->toDateString(),
                'fecha_vencimiento' => now()->addDays(30)->toDateString(),
                'iva_porcentaje' => $ivaDefecto,
                'subtotal' => $calculo['subtotal'],
                'iva_total' => $calculo['iva_total'],
                'importe_total' => $calculo['total'],
                'total_pagado' => 0,
                'pagado' => false,
                'estado' => 'pendiente',
            ]);

            foreach ($calculo['lineas'] as $lineaData) {
                LineaFactura::create([
                    ...$lineaData,
                    'factura_id' => $factura->id,
                ]);
            }

            return $factura;
        });
    }

    public function registrarPago(Factura $factura, array $datos): PagoFactura
    {
        return DB::transaction(function () use ($factura, $datos) {
            $pago = PagoFactura::create([
                'factura_id' => $factura->id,
                'user_id' => auth()->id(),
                'importe' => $datos['importe'],
                'metodo' => $datos['metodo'],
                'es_anticipo' => (bool) ($datos['es_anticipo'] ?? false),
                'fecha_pago' => $datos['fecha_pago'] ?? now()->toDateString(),
                'referencia' => $datos['referencia'] ?? null,
                'notas' => $datos['notas'] ?? null,
            ]);

            $this->recalcularEstadoPagos($factura);

            return $pago;
        });
    }

    public function recalcularEstadoPagos(Factura $factura): void
    {
        $totalPagado = round((float) $factura->pagos()->sum('importe'), 2);
        $importeTotal = round((float) $factura->importe_total, 2);

        $pagado = $importeTotal > 0 ? ($totalPagado >= $importeTotal) : true;
        $estado = $pagado
            ? 'pagada'
            : ($totalPagado > 0 ? 'parcial' : 'pendiente');

        $ultimoPago = $factura->pagos()->latest('fecha_pago')->first();

        $factura->update([
            'total_pagado' => $totalPagado,
            'pagado' => $pagado,
            'estado' => $estado,
            'fecha_pago' => $pagado ? ($ultimoPago?->fecha_pago ?? now()->toDateString()) : null,
        ]);
    }
}

<?php

namespace App\Services;

use App\Models\Compra;
use App\Models\Material;
use App\Models\MovimientoStock;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CompraStockService
{
    /**
     * Calcula totales de líneas de compra a proveedor.
     *
     * @param  array<int, array<string, mixed>>  $lineasInput
     * @return array{lineas: array<int, array<string, mixed>>, subtotal: float, iva_total: float, total: float}
     */
    public function calcularLineasCompra(array $lineasInput, float $ivaDefecto = 21.0): array
    {
        $lineas = [];
        $subtotal = 0.0;
        $ivaTotal = 0.0;

        foreach ($lineasInput as $item) {
            if (empty($item['material_id'])) {
                continue;
            }

            $cantidad = max(0.01, (float) ($item['cantidad'] ?? 0));
            $costeUnitario = max(0, (float) ($item['coste_unitario'] ?? 0));
            $ivaPorcentaje = min(50, max(0, (float) ($item['iva_porcentaje'] ?? $ivaDefecto)));

            $base = round($cantidad * $costeUnitario, 2);
            $iva = round($base * ($ivaPorcentaje / 100), 2);
            $totalLinea = round($base + $iva, 2);

            $subtotal += $base;
            $ivaTotal += $iva;

            $lineas[] = [
                'material_id' => (int) $item['material_id'],
                'cantidad' => $cantidad,
                'coste_unitario' => $costeUnitario,
                'iva_porcentaje' => $ivaPorcentaje,
                'total_linea' => $totalLinea,
            ];
        }

        return [
            'lineas' => $lineas,
            'subtotal' => round($subtotal, 2),
            'iva_total' => round($ivaTotal, 2),
            'total' => round($subtotal + $ivaTotal, 2),
        ];
    }

    public function siguienteCodigoCompra(int $empresaId): string
    {
        $count = Compra::withoutGlobalScope('empresa')
            ->where('empresa_id', $empresaId)
            ->count() + 1;

        return 'CMP-' . str_pad((string) $count, 5, '0', STR_PAD_LEFT);
    }

    /**
     * Marca una compra como recibida e incrementa el stock de cada material atómicamente.
     */
    public function recibirCompra(Compra $compra, ?string $fechaRecepcion = null): Compra
    {
        return DB::transaction(function () use ($compra, $fechaRecepcion) {
            $locked = Compra::lockForUpdate()->with('lineas')->findOrFail($compra->id);

            if ($locked->estado === 'recibido') {
                throw ValidationException::withMessages([
                    'estado' => 'Esta compra ya fue recibida en almacén anteriormente.',
                ]);
            }

            if ($locked->estado === 'cancelado') {
                throw ValidationException::withMessages([
                    'estado' => 'No se puede recibir una compra cancelada.',
                ]);
            }

            if ($locked->lineas->isEmpty()) {
                throw ValidationException::withMessages([
                    'lineas' => 'La compra no tiene líneas de material para dar entrada.',
                ]);
            }

            foreach ($locked->lineas as $linea) {
                $material = Material::lockForUpdate()->findOrFail($linea->material_id);
                $stockAnterior = round((float) $material->stock, 2);
                $stockNuevo = round($stockAnterior + (float) $linea->cantidad, 2);

                $material->stock = $stockNuevo;
                if ((float) $linea->coste_unitario > 0) {
                    $material->precio_coste = $linea->coste_unitario;
                }
                $material->save();

                MovimientoStock::create([
                    'material_id' => $material->id,
                    'user_id' => auth()->id(),
                    'compra_id' => $locked->id,
                    'tipo' => 'entrada',
                    'cantidad' => $linea->cantidad,
                    'stock_anterior' => $stockAnterior,
                    'stock_nuevo' => $stockNuevo,
                    'motivo' => "Recepción compra {$locked->codigo_mostrado}",
                ]);
            }

            $locked->update([
                'estado' => 'recibido',
                'fecha_recepcion' => $fechaRecepcion ?? now()->toDateString(),
            ]);

            return $locked->fresh(['lineas.material', 'proveedor']);
        });
    }
}

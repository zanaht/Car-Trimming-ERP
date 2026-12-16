<?php

namespace App\Http\Controllers;

use App\Models\Compra;
use App\Models\LineaCompra;
use App\Models\Material;
use App\Models\MovimientoStock;
use App\Models\Proveedor;
use App\Services\CompraStockService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CompraController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', Compra::class);

        $estado = $request->get('estado');
        $search = $request->get('search');

        $compras = Compra::with(['proveedor', 'usuario'])
            ->when($estado && array_key_exists($estado, Compra::ESTADOS), function ($query) use ($estado) {
                $query->where('estado', $estado);
            })
            ->when($search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('codigo', 'like', "%{$search}%")
                        ->orWhereHas('proveedor', function ($pq) use ($search) {
                            $pq->where('nombre', 'like', "%{$search}%");
                        });
                });
            })
            ->latest('fecha_pedido')
            ->paginate(15);

        return view('content.compras.index', compact('compras', 'estado', 'search'));
    }

    public function create(Request $request)
    {
        $this->authorize('create', Compra::class);

        $proveedores = Proveedor::orderBy('nombre')->get();
        $materiales = Material::orderBy('nombre')->get();
        $proveedorSeleccionado = $request->get('proveedor_id');
        $ivaDefecto = (float) (auth()->user()->empresa?->iva_defecto ?? 21.00);

        return view('content.compras.create', compact(
            'proveedores',
            'materiales',
            'proveedorSeleccionado',
            'ivaDefecto'
        ));
    }

    public function store(Request $request, CompraStockService $stockService)
    {
        $this->authorize('create', Compra::class);

        $datos = $request->validate([
            'proveedor_id' => ['required', $this->tenantExists('proveedores')],
            'fecha_pedido' => 'required|date',
            'notas' => 'nullable|string|max:2000',
            'lineas' => 'required|array|min:1',
            'lineas.*.material_id' => ['required', $this->tenantExists('materiales')],
            'lineas.*.cantidad' => 'required|numeric|min:0.01',
            'lineas.*.coste_unitario' => 'required|numeric|min:0',
            'lineas.*.iva_porcentaje' => 'nullable|numeric|min:0|max:50',
        ]);

        $empresa = auth()->user()->empresa;
        $ivaDefecto = (float) ($empresa?->iva_defecto ?? 21.00);
        $calculo = $stockService->calcularLineasCompra($datos['lineas'], $ivaDefecto);

        if (empty($calculo['lineas'])) {
            return back()->withErrors(['lineas' => 'Debes añadir al menos un material válido.'])->withInput();
        }

        $recibirAhora = $request->boolean('recibir_ahora');

        $compra = DB::transaction(function () use ($datos, $calculo, $empresa, $stockService, $recibirAhora) {
            $compra = Compra::create([
                'proveedor_id' => $datos['proveedor_id'],
                'user_id' => auth()->id(),
                'codigo' => $stockService->siguienteCodigoCompra($empresa->id),
                'fecha_pedido' => $datos['fecha_pedido'],
                'estado' => 'pedido',
                'subtotal' => $calculo['subtotal'],
                'iva_total' => $calculo['iva_total'],
                'total' => $calculo['total'],
                'notas' => $datos['notas'] ?? null,
            ]);

            foreach ($calculo['lineas'] as $linea) {
                LineaCompra::create([
                    ...$linea,
                    'compra_id' => $compra->id,
                ]);
            }

            if ($recibirAhora) {
                $compra = $stockService->recibirCompra($compra, $datos['fecha_pedido']);
            }

            return $compra;
        });

        return redirect()->route('compras.show', $compra->id)
            ->with('success', $recibirAhora
                ? "Compra {$compra->codigo_mostrado} registrada y stock actualizado en almacén."
                : "Pedido {$compra->codigo_mostrado} guardado correctamente.");
    }

    public function show(Compra $compra)
    {
        $this->authorize('view', $compra);

        $compra->load(['proveedor', 'usuario', 'lineas.material', 'movimientos.material']);

        return view('content.compras.show', compact('compra'));
    }

    public function recibir(Request $request, Compra $compra, CompraStockService $stockService)
    {
        $this->authorize('update', $compra);

        $datos = $request->validate([
            'fecha_recepcion' => 'nullable|date',
        ]);

        $stockService->recibirCompra($compra, $datos['fecha_recepcion'] ?? now()->toDateString());

        return back()->with('success', 'Mercancía recibida: stock incrementado automáticamente.');
    }

    public function destroy(Compra $compra)
    {
        $this->authorize('delete', $compra);

        if ($compra->estado === 'recibido') {
            return back()->with('error', 'No se puede eliminar una compra ya recibida porque alteraría el historial de inventario.');
        }

        $compra->delete();

        return redirect()->route('compras.index')->with('success', 'Pedido de compra eliminado.');
    }

    public function movimientos(Request $request)
    {
        $this->authorize('viewAny', Compra::class);

        $tipo = $request->get('tipo');
        $movimientos = MovimientoStock::with(['material', 'compra', 'encargo', 'usuario'])
            ->when($tipo && in_array($tipo, ['entrada', 'salida', 'ajuste'], true), function ($query) use ($tipo) {
                $query->where('tipo', $tipo);
            })
            ->latest()
            ->paginate(25);

        return view('content.compras.movimientos', compact('movimientos', 'tipo'));
    }
}

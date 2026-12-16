<?php

namespace App\Http\Controllers;

use App\Models\Material;
use Illuminate\Http\Request;

class MaterialController extends Controller
{
    // Vista principal: si no hay $tipo, muestra los bloques. Si hay $tipo, muestra la tabla.
    public function index(Request $request)
    {
        $this->authorize('viewAny', Material::class);

        $search = $request->get('search');
        $tipo = $request->get('tipo');

        $materialesBajoStock = Material::whereColumn('stock', '<=', 'stock_minimo')->get();

        // Si hay una búsqueda o se ha seleccionado un tipo, mostramos la tabla
        if ($search || $tipo) {
            $materiales = Material::when($search, function ($query, $search) {
                return $query->where(function ($q) use ($search) {
                    $q->where('nombre', 'like', "%{$search}%")
                        ->orWhere('tipo', 'like', "%{$search}%");
                });
            })
            ->when($tipo, function ($query, $tipo) {
                return $query->where('tipo', $tipo);
            })
            ->orderBy('nombre')
            ->paginate(20);

            return view('content.materiales.index', compact('materiales', 'search', 'tipo', 'materialesBajoStock'));
        }

        // Si no hay nada seleccionado, mostramos la rejilla de categorías y resumen
        $categorias = Material::select('tipo', \DB::raw('count(*) as total'))
            ->groupBy('tipo')
            ->get();

        $totalMateriales = Material::count();
        $valorInventario = Material::selectRaw('SUM(stock * precio_unitario) as total')->value('total') ?? 0;

        return view('content.materiales.categorias', compact('categorias', 'materialesBajoStock', 'totalMateriales', 'valorInventario'));
    }

    public function create()
    {
        $this->authorize('create', Material::class);

        // Definimos las categorías oficiales del taller
        $categorias = [
            'Tejidos y pieles',
            'Espumas y rellenos',
            'Hilos y sistemas de costura',
            'Elementos metálicos y fijaciones',
            'Adhesivos y selladores',
            'Preparación de superficies'
        ];
        
        return view('content.materiales.create', compact('categorias'));
    }

    public function store(Request $request)
    {
        $this->authorize('create', Material::class);

        $datos = $this->validarMaterial($request);
        Material::create($datos);
        return redirect()->route('materiales.index');
    }

    public function edit($id)
    {
        $material = Material::findOrFail($id);
        $this->authorize('update', $material);

        $categorias = [
            'Tejidos y pieles',
            'Espumas y rellenos',
            'Hilos y sistemas de costura',
            'Elementos metálicos y fijaciones',
            'Adhesivos y selladores',
            'Preparación de superficies'
        ];
        return view('content.materiales.edit', compact('material', 'categorias'));
    }

    public function update(Request $request, $id)
    {
        $material = Material::findOrFail($id);
        $this->authorize('update', $material);

        $datos = $this->validarMaterial($request);
        $material->update($datos);
        return redirect()->route('materiales.index');
    }

    public function destroy($id)
    {
        $material = Material::findOrFail($id);
        $this->authorize('delete', $material);

        $material->delete();
        return redirect()->route('materiales.index');
    }

    private function validarMaterial(Request $request): array
    {
        return $request->validate([
            'proveedor_id' => ['nullable', $this->tenantExists('proveedores')],
            'nombre' => 'required|string|max:255',
            'sku' => 'nullable|string|max:60',
            'tipo' => 'required|string|max:100',
            'unidad' => 'required|string|max:50',
            'precio_unitario' => 'required|numeric|min:0',
            'precio_coste' => 'nullable|numeric|min:0',
            'stock' => 'required|numeric|min:0',
            'stock_minimo' => 'nullable|numeric|min:0',
            'descripcion' => 'nullable|string|max:1000',
        ]);
    }

    /**
     * Buscador de materiales para el autocompletado (API interna)
     */
    public function buscar(Request $request)
    {
        $this->authorize('viewAny', Material::class);

        $term = $request->query('q');
        if (!$term) return response()->json([]);

        $materiales = Material::where(function ($query) use ($term) {
            $query->where('nombre', 'like', "%{$term}%")
                ->orWhere('tipo', 'like', "%{$term}%");
        })
            ->limit(10)
            ->get();

        return response()->json($materiales);
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Proveedor;
use Illuminate\Http\Request;

class ProveedorController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', Proveedor::class);

        $search = $request->get('search');

        $proveedores = Proveedor::withCount(['materiales', 'compras'])
            ->when($search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('nombre', 'like', "%{$search}%")
                        ->orWhere('nif_cif', 'like', "%{$search}%")
                        ->orWhere('persona_contacto', 'like', "%{$search}%")
                        ->orWhere('categoria_principal', 'like', "%{$search}%");
                });
            })
            ->orderBy('nombre')
            ->paginate(15);

        return view('content.proveedores.index', compact('proveedores', 'search'));
    }

    public function create()
    {
        $this->authorize('create', Proveedor::class);

        return view('content.proveedores.create');
    }

    public function store(Request $request)
    {
        $this->authorize('create', Proveedor::class);

        $datos = $this->validarProveedor($request);
        $proveedor = Proveedor::create($datos);

        return redirect()->route('proveedores.show', $proveedor->id)
            ->with('success', 'Proveedor registrado correctamente.');
    }

    public function show(Proveedor $proveedor)
    {
        $this->authorize('view', $proveedor);

        $proveedor->load(['materiales', 'compras']);

        return view('content.proveedores.show', compact('proveedor'));
    }

    public function edit(Proveedor $proveedor)
    {
        $this->authorize('update', $proveedor);

        return view('content.proveedores.edit', compact('proveedor'));
    }

    public function update(Request $request, Proveedor $proveedor)
    {
        $this->authorize('update', $proveedor);

        $datos = $this->validarProveedor($request);
        $proveedor->update($datos);

        return redirect()->route('proveedores.show', $proveedor->id)
            ->with('success', 'Proveedor actualizado correctamente.');
    }

    public function destroy(Proveedor $proveedor)
    {
        $this->authorize('delete', $proveedor);

        $proveedor->delete();

        return redirect()->route('proveedores.index')
            ->with('success', 'Proveedor eliminado.');
    }

    private function validarProveedor(Request $request): array
    {
        return $request->validate([
            'nombre' => 'required|string|max:255',
            'nif_cif' => 'nullable|string|max:30',
            'persona_contacto' => 'nullable|string|max:120',
            'telefono' => 'nullable|string|max:30',
            'email' => 'nullable|email|max:255',
            'direccion' => 'nullable|string|max:255',
            'categoria_principal' => 'nullable|string|max:80',
            'notas' => 'nullable|string|max:2000',
        ]);
    }
}

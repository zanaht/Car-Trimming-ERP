<?php

namespace App\Http\Controllers;

use App\Models\UsoMaterial;
use App\Models\Material;
use App\Models\Encargo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class UsoMaterialController extends Controller
{
    // Aquí saco el historial de qué materiales se han ido usando.
    public function index()
    {
        $this->authorize('viewAny', UsoMaterial::class);

        $usos = UsoMaterial::with(['encargo.vehiculo', 'material'])->latest()->get();
        return view('content.usos_materiales.index', compact('usos'));
    }

    // Para registrar un uso, paso la lista de encargos abiertos y los materiales
    // que tenemos en stock. 
    public function create()
    {
        $this->authorize('create', UsoMaterial::class);

        $encargos = Encargo::with('vehiculo.cliente')->get();
        $materiales = Material::all();
        return view('content.usos_materiales.create', compact('encargos', 'materiales'));
    }

    // Cuando guardas, busco el precio que tiene el material en ese momento y
    // lo multiplico por la cantidad que se diga. Así calculo el coste total automáticamente.
    public function store(Request $request)
    {
        $this->authorize('create', UsoMaterial::class);

        $datos = $request->validate([
            'encargo_id' => ['required', $this->tenantExists('encargos')],
            'material_id' => ['required', $this->tenantExists('materiales')],
            'cantidad' => 'required|numeric|min:0.01',
        ]);

        $material = Material::findOrFail($datos['material_id']);

        DB::transaction(function () use ($datos, $material) {
            UsoMaterial::create([
                'encargo_id' => $datos['encargo_id'],
                'material_id' => $datos['material_id'],
                'cantidad' => $datos['cantidad'],
                'costo_total' => $material->precio_unitario * $datos['cantidad'],
            ]);
        });

        return redirect()->route('usos_materiales.index')->with('success', 'Registro creado.');
    }

    // Si te has equivocado al poner la cantidad o la pieza, aquí busco el registro
    // y te vuelvo a cargar los desplegables por si necesitas cambiar de material.
    public function edit($id)
    {
        $uso = UsoMaterial::findOrFail($id);
        $this->authorize('update', $uso);

        $encargos = Encargo::with('vehiculo.cliente')->get();
        $materiales = Material::all();
        return view('content.usos_materiales.edit', compact('uso', 'encargos', 'materiales'));
    }

    // Al actualizar, vuelvo a hacer el cálculo del coste total. 
    public function update(Request $request, $id)
    {
        $uso = UsoMaterial::findOrFail($id);
        $this->authorize('update', $uso);

        $datos = $request->validate([
            'encargo_id' => ['required', $this->tenantExists('encargos')],
            'material_id' => ['required', $this->tenantExists('materiales')],
            'cantidad' => 'required|numeric|min:0.01',
        ]);

        $material = Material::findOrFail($datos['material_id']);

        DB::transaction(function () use ($uso, $datos, $material) {
            $uso->update([
                'encargo_id' => $datos['encargo_id'],
                'material_id' => $datos['material_id'],
                'cantidad' => $datos['cantidad'],
                'costo_total' => $material->precio_unitario * $datos['cantidad'],
            ]);
        });

        return redirect()->route('usos_materiales.index')->with('success', 'Registro actualizado.');
    }

    // Si borras un registro, simplemente desaparece del historial del encargo.
    public function destroy($id)
    {
        $uso = UsoMaterial::findOrFail($id);
        $this->authorize('delete', $uso);

        DB::transaction(function () use ($uso) {
            $uso->delete();
        });
        return redirect()->back()->with('success', 'Eliminado correctamente.');
    }
}

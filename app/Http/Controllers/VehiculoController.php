<?php

namespace App\Http\Controllers;

use App\Models\Vehiculo;
use App\Models\Cliente;
use Illuminate\Http\Request;

class VehiculoController extends Controller
{
    // Sacamos la lista de todos los coches que tenemos registrados.
    // He usado el "with('cliente')" porque así Laravel trae el nombre del dueño 
    // de una sola vez y no va preguntando a la base de datos por cada coche.
    public function index(Request $request)
    {
        $this->authorize('viewAny', Vehiculo::class);

        $search = $request->get('search');

        $vehiculos = Vehiculo::with('cliente')
            ->when($search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('marca', 'like', "%{$search}%")
                        ->orWhere('modelo', 'like', "%{$search}%")
                        ->orWhere('matricula', 'like', "%{$search}%")
                        ->orWhereHas('cliente', function ($cliente) use ($search) {
                            $cliente->where('nombre', 'like', "%{$search}%");
                        });
                });
            })
            ->orderBy('created_at', 'desc')
            ->paginate(15);

        return view('content.vehiculos.index', compact('vehiculos', 'search'));
    }

    public function create()
    {
        $this->authorize('create', Vehiculo::class);

        $clientes = Cliente::all();
        return view('content.vehiculos.create', compact('clientes'));
    }

    // Aquí guardamos los datos del vehículo (matrícula, marca, modelo...).
    public function store(Request $request)
    {
        $this->authorize('create', Vehiculo::class);

        $datos = $this->validar($request);
        $datos['matricula'] = $this->normalizarMatricula($datos['matricula']);
        Vehiculo::create($datos);
        return redirect()->route('vehiculos.index');
    }

    public function edit($id)
    {
        $vehiculo = Vehiculo::findOrFail($id);
        $this->authorize('update', $vehiculo);

        $clientes = Cliente::all();
        return view('content.vehiculos.edit', compact('vehiculo', 'clientes'));
    }

    // Actualizamos la ficha del vehículo con los nuevos datos que vengan del formulario.
    public function update(Request $request, $id)
    {
        $vehiculo = Vehiculo::findOrFail($id);
        $this->authorize('update', $vehiculo);

        $datos = $this->validar($request);
        $datos['matricula'] = $this->normalizarMatricula($datos['matricula']);
        $vehiculo->update($datos);
        return redirect()->route('vehiculos.index');
    }

    private function validar(Request $request): array
    {
        return $request->validate([
            'cliente_id' => ['required', $this->tenantExists('clientes')],
            'marca' => 'required|string|max:50',
            'modelo' => 'required|string|max:50',
            'matricula' => ['required', 'string', 'max:15', 'regex:/^[A-Za-z0-9\s\-]+$/'],
        ]);
    }

    private function normalizarMatricula(string $matricula): string
    {
        return strtoupper(trim(preg_replace('/\s+/', ' ', $matricula)));
    }

    // Borramos el coche del sistema. 
    public function destroy($id)
    {
        $vehiculo = Vehiculo::findOrFail($id);
        $this->authorize('delete', $vehiculo);

        $vehiculo->delete();
        return redirect()->route('vehiculos.index');
    }
}

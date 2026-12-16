<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use Illuminate\Http\Request;

class ClienteController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', Cliente::class);

        $search = $request->get('search');
        $tipo = $request->get('tipo');

        $clientes = Cliente::with(['vehiculos.encargos.factura'])
            ->when($tipo && in_array($tipo, array_keys(Cliente::TIPOS), true), function ($query) use ($tipo) {
                $query->where('tipo_cliente', $tipo);
            })
            ->when($search, function ($query, $search) {
                return $query->where(function ($q) use ($search) {
                    $q->where('nombre', 'like', "%{$search}%")
                        ->orWhere('apellido', 'like', "%{$search}%")
                        ->orWhere('razon_social', 'like', "%{$search}%")
                        ->orWhere('nif_cif', 'like', "%{$search}%")
                        ->orWhere('telefono', 'like', "%{$search}%")
                        ->orWhere('correo', 'like', "%{$search}%");
                });
            })
            ->orderBy('created_at', 'desc')
            ->paginate(15);

        return view('content.clientes.index', compact('clientes', 'search', 'tipo'));
    }

    public function create()
    {
        $this->authorize('create', Cliente::class);

        return view('content.clientes.create');
    }

    public function store(Request $request)
    {
        $this->authorize('create', Cliente::class);

        $datos = $this->validarCliente($request);
        $cliente = Cliente::create($datos);

        return redirect()->route('clientes.show', $cliente->id)
            ->with('success', 'Cliente registrado correctamente.');
    }

    public function show(string $id)
    {
        $cliente = Cliente::with([
            'vehiculos.encargos.presupuesto',
            'vehiculos.encargos.factura',
            'interacciones.autor',
            'solicitudes',
        ])->findOrFail($id);

        $this->authorize('view', $cliente);

        return view('content.clientes.show', compact('cliente'));
    }

    public function edit(string $id)
    {
        $cliente = Cliente::findOrFail($id);
        $this->authorize('update', $cliente);

        return view('content.clientes.edit', compact('cliente'));
    }

    public function update(Request $request, string $id)
    {
        $cliente = Cliente::findOrFail($id);
        $this->authorize('update', $cliente);

        $datos = $this->validarCliente($request);
        $cliente->update($datos);

        return redirect()->route('clientes.show', $cliente->id)
            ->with('success', 'Datos del cliente actualizados.');
    }

    public function destroy(string $id)
    {
        $cliente = Cliente::findOrFail($id);
        $this->authorize('delete', $cliente);

        $cliente->delete();

        return redirect()->route('clientes.index')
            ->with('success', 'Cliente eliminado del sistema.');
    }

    private function validarCliente(Request $request): array
    {
        return $request->validate([
            'tipo_cliente' => 'nullable|in:particular,concesionario,flota',
            'nombre' => 'required|string|max:120',
            'apellido' => 'nullable|string|max:120',
            'razon_social' => 'nullable|string|max:255',
            'nif_cif' => 'nullable|string|max:30',
            'telefono' => 'required|string|max:30',
            'correo' => 'nullable|email|max:255',
            'direccion_fiscal' => 'nullable|string|max:255',
            'ciudad' => 'nullable|string|max:100',
            'codigo_postal' => 'nullable|string|max:20',
            'origen' => 'nullable|string|max:40',
            'notas_crm' => 'nullable|string|max:2000',
        ]);
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Foto;
use App\Models\Encargo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class FotoController extends Controller
{
    // Listado de fotos. He metido el "with" para que Laravel no haga mil consultas 
    // a la base de datos al querer sacar el nombre del cliente y el coche.
    public function index()
    {
        $this->authorize('viewAny', Foto::class);

        $fotos = Foto::with('encargo.vehiculo.cliente')->latest()->get();
        return view('content.fotos.index', compact('fotos'));
    }

    // Para el formulario de subida, necesito pasarle los encargos activos.
    // Así el usuario solo tiene que elegir el coche en el desplegable.
    public function create()
    {
        $this->authorize('create', Foto::class);

        $encargos = Encargo::with('vehiculo.cliente')->get();
        // Obtenemos las categorías que ya se han usado antes
        $categorias = Foto::whereNotNull('categoria_texto')
            ->distinct()
            ->pluck('categoria_texto');
            
        return view('content.fotos.create', compact('encargos', 'categorias'));
    }

    // Aquí guardamos la foto. Primero chequeamos que sea una imagen y que no pese
    // un mundo (máximo 2MB). Si el archivo llega bien, lo movemos a la carpeta 'trabajos'.
    public function store(Request $request)
    {
        $this->authorize('create', Foto::class);

        $request->validate([
            'foto' => 'required|image|max:10240',
            'encargo_id' => ['required', $this->tenantExists('encargos')],
        ]);

        if ($request->hasFile('foto')) {
            // Guardamos el archivo físico en el storage público
            $ruta = $request->file('foto')->store('trabajos', 'public');

            // Metemos los datos en la base de datos
            Foto::create([
                'encargo_id' => $request->encargo_id,
                'ruta' => $ruta,
                'descripcion' => $request->descripcion,
                'titulo_galeria' => $request->titulo_galeria,
                'categoria_texto' => $request->categoria_texto,
                'categoria_badge' => $request->categoria_badge, // Guardamos el color elegido
                'es_publica' => true
            ]);
        }

        return redirect()->route('fotos.index')->with('success', 'Foto subida con éxito');
    }

    public function edit($id)
    {
        $foto = Foto::findOrFail($id);
        $this->authorize('update', $foto);

        $encargos = Encargo::with('vehiculo.cliente')->get();
        return view('content.fotos.edit', compact('foto', 'encargos'));
    }

    // Si actualizamos la foto y subimos un archivo nuevo, borramos el antiguo del
    // disco.
    public function update(Request $request, $id)
    {
        $foto = Foto::findOrFail($id);
        $this->authorize('update', $foto);

        $request->validate([
            'encargo_id' => ['required', $this->tenantExists('encargos')],
            'foto' => 'nullable|image|max:10240',
        ]);

        if ($request->hasFile('foto')) {
            Storage::disk('public')->delete($foto->ruta);
            $foto->ruta = $request->file('foto')->store('trabajos', 'public');
        }

        $foto->encargo_id = $request->encargo_id;
        $foto->descripcion = $request->descripcion;
        $foto->titulo_galeria = $request->titulo_galeria;
        $foto->categoria_texto = $request->categoria_texto;
        $foto->save();

        return redirect()->route('fotos.index')->with('success', 'Registro actualizado.');
    }

    // Para borrar la foto, primero la quitamos del disco y luego de la base de datos.
    // Es clave hacerlo en este orden para que no se nos quede el archivo colgado.
    public function destroy($id)
    {
        $foto = Foto::findOrFail($id);
        $this->authorize('delete', $foto);
        
        // Primero borramos el archivo real del servidor
        Storage::disk('public')->delete($foto->ruta);
        
        // Y luego borramos la fila en la BD
        $foto->delete();

        return redirect()->back()->with('success', 'Foto eliminada.');
    }
}
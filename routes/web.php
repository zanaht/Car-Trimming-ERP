<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ClienteController;
use App\Http\Controllers\VehiculoController;
use App\Http\Controllers\EncargoController;
use App\Http\Controllers\MaterialController;
use App\Http\Controllers\CitaController;
use App\Http\Controllers\UsoMaterialController;
use App\Http\Controllers\FotoController;
use App\Http\Controllers\FacturaController;
use App\Http\Controllers\PresupuestoController;
use App\Http\Controllers\AltaTrabajoController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\AnalyticsController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\ManualController;
use App\Http\Controllers\dashboard\Analytics;
use App\Http\Controllers\VehiculoDataController;

/*
|--------------------------------------------------------------------------
| RUTAS PÚBLICAS (Sin autenticación)
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    $fotos = \App\Models\Foto::where('es_publica', true)
        ->where('tipo', '!=', 'despues')
        ->with('despues')
        ->latest()
        ->get();
    return view('content.pages.landing', compact('fotos'));
})->name('landing');

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
Route::post('/register', [AuthController::class, 'register']);
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

/*
|--------------------------------------------------------------------------
| RUTAS PROTEGIDAS (Solo personal autenticado)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'tenant'])->group(function () {

    // --- RUTAS CRÍTICAS DE EDICIÓN Y CREACIÓN (Solamente Administradores) ---
    Route::middleware(['admin'])->group(function () {
        // Cruds Críticos (Excepto Index/Show)
        Route::resource('materiales', MaterialController::class)->except(['index', 'show']);
        Route::resource('vehiculos', VehiculoController::class)->except(['index', 'show']);
        Route::resource('encargos', EncargoController::class)->except(['index', 'show']);
        Route::resource('citas', CitaController::class)->except(['index', 'show']);
        Route::resource('usos_materiales', UsoMaterialController::class)->except(['index', 'show']);
        Route::resource('fotos', FotoController::class)->only(['edit', 'update', 'destroy']);
        Route::resource('facturas', FacturaController::class)->except(['index', 'show']);
        Route::patch('/facturas/{id}/pagar', [FacturaController::class, 'marcarPagado'])->name('facturas.marcarPagado');
        Route::post('/presupuestos/{id}/quick-update', [PresupuestoController::class, 'quickUpdate'])->name('presupuestos.quickUpdate');
        Route::get('/presupuestos/{id}/imprimir', [PresupuestoController::class, 'imprimir'])->name('presupuestos.imprimir');
        Route::resource('presupuestos', PresupuestoController::class)->except(['index', 'show']);

        // GESTIÓN DE USUARIOS
        Route::get('/usuarios', [UserController::class, 'index'])->name('usuarios.index');
        Route::post('/usuarios', [UserController::class, 'store'])->name('usuarios.store');
        Route::put('/usuarios/{usuario}', [UserController::class, 'update'])->name('usuarios.update');
        Route::delete('/usuarios/{usuario}', [UserController::class, 'destroy'])->name('usuarios.destroy');

        // CONFIGURACIÓN DEL TALLER
        Route::get('/mi-taller', [\App\Http\Controllers\EmpresaController::class, 'edit'])->name('empresa.edit');
        Route::put('/mi-taller', [\App\Http\Controllers\EmpresaController::class, 'update'])->name('empresa.update');

        // CMS GALERÍA PÚBLICA
        Route::resource('galeria', \App\Http\Controllers\GaleriaController::class)->only(['index', 'store', 'destroy']);
    });

    // --- RUTAS DE TRABAJO DIARIO (Accesibles para todo el personal) ---
    Route::get('/nuevo-trabajo', [AltaTrabajoController::class, 'create'])->name('trabajo.create');
    Route::post('/nuevo-trabajo', [AltaTrabajoController::class, 'store'])->name('trabajo.store');
    Route::get('/api/clientes/buscar', [AltaTrabajoController::class, 'buscarCliente'])->name('api.clientes.buscar');
    Route::get('/api/materiales/buscar', [MaterialController::class, 'buscar'])->name('api.materiales.buscar');
    Route::get('/api/vehiculos/marcas', [VehiculoDataController::class, 'buscarMarcas'])->name('api.vehiculos.marcas');
    Route::get('/api/vehiculos/modelos', [VehiculoDataController::class, 'buscarModelos'])->name('api.vehiculos.modelos');

    // --- RUTAS DE VISUALIZACIÓN Y TRABAJO (Admins y Operarios) ---

    Route::get('/dashboard', [Analytics::class, 'index'])->name('dashboard-analytics');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
  Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
  Route::get('/manual', [ManualController::class, 'index'])->name('manual.index');

    // Módulos Read-Only
    Route::get('/materiales/categoria/{tipo}', [MaterialController::class, 'index'])->name('materiales.categoria');
    Route::get('/materiales', [MaterialController::class, 'index'])->name('materiales.index');
    Route::resource('materiales', MaterialController::class)->only(['show']);

    Route::resource('vehiculos', VehiculoController::class)->only(['index', 'show']);
    Route::get('/encargos/rechazados', [EncargoController::class, 'rechazados'])->name('encargos.rechazados');
    Route::get('/encargos/historial', [EncargoController::class, 'historial'])->name('encargos.historial');
    Route::resource('encargos', EncargoController::class)->only(['index', 'show']);

    Route::get('/calendario', [CitaController::class, 'showCalendar'])->name('citas.calendario');
    Route::get('/api/eventos', [CitaController::class, 'getEvents'])->name('api.eventos');
    Route::get('/api/disponibilidad', [CitaController::class, 'checkAvailability'])->name('api.disponibilidad');
    Route::get('/api/disponibilidad-mensual', [CitaController::class, 'getMonthlyAvailability'])->name('api.disponibilidad-mensual');
    Route::resource('citas', CitaController::class)->only(['index', 'show']);

    Route::resource('usos_materiales', UsoMaterialController::class)->only(['index', 'show']);
    Route::resource('fotos', FotoController::class)->only(['index', 'show', 'create', 'store']);
    Route::get('/facturas/{id}/imprimir', [FacturaController::class, 'imprimir'])->name('facturas.imprimir');
    Route::resource('facturas', FacturaController::class)->only(['index', 'show']);
    Route::resource('presupuestos', PresupuestoController::class)->only(['index', 'show']);

    Route::resource('clientes', ClienteController::class);

    // CRM Comercial (Solicitudes/Leads e Interacciones, protegido por Policies)
    Route::get('/crm/solicitudes', [\App\Http\Controllers\SolicitudPresupuestoController::class, 'index'])->name('solicitudes.index');
    Route::post('/crm/solicitudes', [\App\Http\Controllers\SolicitudPresupuestoController::class, 'store'])->name('solicitudes.store');
    Route::get('/crm/solicitudes/{solicitud}', [\App\Http\Controllers\SolicitudPresupuestoController::class, 'show'])->name('solicitudes.show');
    Route::patch('/crm/solicitudes/{solicitud}/etapa', [\App\Http\Controllers\SolicitudPresupuestoController::class, 'updateEtapa'])->name('solicitudes.etapa');
    Route::post('/crm/solicitudes/{solicitud}/convertir', [\App\Http\Controllers\SolicitudPresupuestoController::class, 'convertirAEncargo'])->name('solicitudes.convertir');
    Route::delete('/crm/solicitudes/{solicitud}', [\App\Http\Controllers\SolicitudPresupuestoController::class, 'destroy'])->name('solicitudes.destroy');

    Route::post('/crm/interacciones', [\App\Http\Controllers\InteraccionCrmController::class, 'store'])->name('interacciones.store');
    Route::patch('/crm/interacciones/{interaccion}/toggle', [\App\Http\Controllers\InteraccionCrmController::class, 'toggleCompletada'])->name('interacciones.toggle');
    Route::delete('/crm/interacciones/{interaccion}', [\App\Http\Controllers\InteraccionCrmController::class, 'destroy'])->name('interacciones.destroy');

    // Kanbans y Flujos de Taller (Operarios deben poder mover tarjetas)

    Route::get('/taller/recepcion', [EncargoController::class, 'kanbanRecepcion'])->name('encargos.recepcion');
    Route::get('/taller/produccion', [EncargoController::class, 'kanbanProduccion'])->name('encargos.produccion');
    Route::post('/encargos/{id}/status', [EncargoController::class, 'cambiarEstado'])->name('encargos.updateStatus');
    Route::post('/encargos/{id}/aceptar-programar', [EncargoController::class, 'aceptarYProgramar'])->name('encargos.aceptar-programar');

});

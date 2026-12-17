<?php

namespace App\Http\Controllers\dashboard;

use App\Http\Controllers\Controller;
use App\Models\Cliente;
use App\Models\Compra;
use App\Models\Encargo;
use App\Models\Factura;
use App\Models\InteraccionCrm;
use App\Models\Material;
use App\Models\Presupuesto;
use App\Models\SolicitudPresupuesto;
use Carbon\Carbon;

class Analytics extends Controller
{
    public function index()
    {
        $user = auth()->user();
        setPermissionsTeamId($user->empresa_id);

        $puedeVerFinanzas = $user->esAdmin() || $user->hasPermissionTo('facturas.ver');
        $puedeVerCrm = $user->esAdmin() || $user->hasPermissionTo('clientes.gestionar');

        $totalClientes = Cliente::count();
        $encargosActivos = Encargo::whereNotIn('estado', ['Finalizado', 'Entregado', 'Cancelado'])->count();
        $encargosCompletados = Encargo::whereIn('estado', ['Finalizado', 'Entregado'])->count();
        $presupuestosPendientes = Presupuesto::where(function ($q) {
            $q->where('aceptado', 0)->orWhereNull('aceptado');
        })->count();
        $totalMateriales = Material::count();

        // Finanzas reales (solo roles con permiso financiero)
        $dineroPendiente = 0.0;
        $ingresosReales = 0.0;
        $ingresosPendientesCobro = 0.0;
        $gastosCompras = 0.0;
        $beneficioNeto = 0.0;
        $ingresosMesActual = 0.0;
        $comprasMesActual = 0.0;
        $serieMeses = [];
        $serieIngresos = [];
        $serieCompras = [];
        $ultimasFacturas = collect();

        if ($puedeVerFinanzas) {
            $dineroPendiente = (float) (Presupuesto::where(function ($q) {
                $q->where('aceptado', 0)->orWhereNull('aceptado');
            })->sum('total') ?? 0);

            $facturasActivas = Factura::where(function ($q) {
                $q->whereNull('estado')->orWhere('estado', '!=', 'anulada');
            })->get(['importe_total', 'total_pagado', 'pagado', 'fecha_emision', 'created_at']);

            foreach ($facturasActivas as $fac) {
                $cobrado = (float) $fac->total_pagado > 0
                    ? (float) $fac->total_pagado
                    : ($fac->pagado ? (float) $fac->importe_total : 0.0);

                $ingresosReales += $cobrado;
                $ingresosPendientesCobro += max(0, (float) $fac->importe_total - $cobrado);

                $fechaFac = $fac->fecha_emision ?? $fac->created_at;
                if ($fechaFac && Carbon::parse($fechaFac)->isSameMonth(now())) {
                    $ingresosMesActual += (float) $fac->importe_total;
                }
            }

            $comprasRecibidas = Compra::where('estado', 'recibido')->get(['total', 'fecha_recepcion', 'fecha_pedido']);
            $gastosCompras = (float) $comprasRecibidas->sum('total');
            $comprasMesActual = (float) $comprasRecibidas->filter(function ($c) {
                $fecha = $c->fecha_recepcion ?? $c->fecha_pedido;
                return $fecha && Carbon::parse($fecha)->isSameMonth(now());
            })->sum('total');

            $beneficioNeto = round($ingresosReales - $gastosCompras, 2);

            for ($i = 5; $i >= 0; $i--) {
                $mes = now()->copy()->subMonths($i);
                $serieMeses[] = ucfirst($mes->translatedFormat('M Y'));

                $totalMesFact = $facturasActivas->filter(function ($f) use ($mes) {
                    $fecha = $f->fecha_emision ?? $f->created_at;
                    return $fecha && Carbon::parse($fecha)->isSameMonth($mes);
                })->sum('importe_total');

                $totalMesComp = $comprasRecibidas->filter(function ($c) use ($mes) {
                    $fecha = $c->fecha_recepcion ?? $c->fecha_pedido;
                    return $fecha && Carbon::parse($fecha)->isSameMonth($mes);
                })->sum('total');

                $serieIngresos[] = round((float) $totalMesFact, 2);
                $serieCompras[] = round((float) $totalMesComp, 2);
            }

            $ultimasFacturas = Factura::with('encargo.vehiculo.cliente')->latest()->take(5)->get();
        }

        // CRM del taller
        $leadsActivos = 0;
        $leadsNuevos = 0;
        $valorEmbudo = 0.0;
        $recordatoriosCrm = collect();
        $leadsSeguimientoHoy = collect();

        if ($puedeVerCrm) {
            $leadsActivos = SolicitudPresupuesto::whereNotIn('etapa', ['ganado', 'perdido'])->count();
            $leadsNuevos = SolicitudPresupuesto::where('etapa', 'nuevo')->count();
            $valorEmbudo = (float) (SolicitudPresupuesto::whereNotIn('etapa', ['ganado', 'perdido'])->sum('importe_estimado') ?? 0);

            $recordatoriosCrm = InteraccionCrm::with(['cliente', 'solicitud'])
                ->where('completada', false)
                ->whereNotNull('fecha_recordatorio')
                ->whereDate('fecha_recordatorio', '<=', Carbon::today())
                ->orderBy('fecha_recordatorio')
                ->take(5)
                ->get();

            $leadsSeguimientoHoy = SolicitudPresupuesto::whereNotIn('etapa', ['ganado', 'perdido'])
                ->whereNotNull('fecha_proximo_seguimiento')
                ->whereDate('fecha_proximo_seguimiento', '<=', Carbon::today())
                ->orderBy('fecha_proximo_seguimiento')
                ->take(5)
                ->get();
        }

        // Citas y producción
        $citasHoy = Encargo::with('vehiculo.cliente')
            ->whereDate('cita_revision', Carbon::today())
            ->where('estado', 'Cita Agendada')
            ->get();

        $citasManana = Encargo::whereDate('cita_revision', Carbon::tomorrow())
            ->where('estado', 'Cita Agendada')
            ->count();

        $citasProximas = Encargo::with('vehiculo.cliente')
            ->whereBetween('cita_revision', [Carbon::tomorrow(), Carbon::today()->addDays(7)])
            ->where('estado', 'Cita Agendada')
            ->orderBy('cita_revision', 'asc')
            ->get();

        $citasAtrasadas = Encargo::whereDate('cita_revision', '<', Carbon::today())
            ->where('estado', 'Cita Agendada')
            ->count();

        $totalCitasPendientes = Encargo::where('estado', 'Cita Agendada')
            ->whereNotNull('cita_revision')
            ->count();

        $entregasUrgentes = Encargo::with('vehiculo.cliente')
            ->whereIn('estado', ['En Produccion', 'Esperando Recogida'])
            ->where(function ($q) {
                $q->whereDate('cita_recogida', '<=', Carbon::today()->addDays(2))
                    ->orWhere('estado', 'Esperando Recogida');
            })
            ->get();

        $materialesBajoStock = Material::whereColumn('stock', '<=', 'stock_minimo')
            ->where('stock_minimo', '>', 0)
            ->get();

        $ultimosEncargos = Encargo::with(['vehiculo.cliente', 'presupuesto'])->latest()->take(5)->get();

        return view('content.dashboard.dashboards-analytics', compact(
            'puedeVerFinanzas',
            'puedeVerCrm',
            'dineroPendiente',
            'totalClientes',
            'presupuestosPendientes',
            'encargosActivos',
            'encargosCompletados',
            'totalMateriales',
            'ingresosReales',
            'ingresosPendientesCobro',
            'gastosCompras',
            'beneficioNeto',
            'ingresosMesActual',
            'comprasMesActual',
            'serieMeses',
            'serieIngresos',
            'serieCompras',
            'leadsActivos',
            'leadsNuevos',
            'valorEmbudo',
            'recordatoriosCrm',
            'leadsSeguimientoHoy',
            'citasHoy',
            'citasManana',
            'citasProximas',
            'citasAtrasadas',
            'ultimasFacturas',
            'materialesBajoStock',
            'totalCitasPendientes',
            'entregasUrgentes',
            'ultimosEncargos'
        ));
    }
}

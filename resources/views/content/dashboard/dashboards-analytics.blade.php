@extends('layouts/contentNavbarLayout')
@section('title', 'Panel Principal - ' . (auth()->user()->empresa?->nombre ?? 'GestorTaller'))

@section('vendor-style')
@vite(['resources/assets/vendor/libs/apex-charts/apex-charts.scss'])
<style>
    .card-pro { border: none; box-shadow: 0 0.125rem 0.25rem rgba(161, 172, 184, 0.35); border-radius: 0.5rem; }
    .card-accent-primary { border-top: 4px solid #696cff; }
    .card-accent-success { border-top: 4px solid #71dd37; }
    .card-accent-warning { border-top: 4px solid #ffab00; }
    .card-accent-danger { border-top: 4px solid #ff4d4f; }
    .card-accent-info { border-top: 4px solid #03c3ec; }
    .kpi-title { font-size: 0.78rem; font-weight: 700; color: #8592a3; text-transform: uppercase; letter-spacing: 0.5px; }
    .table-pro thead th { background-color: #fcfdfe; color: #566a7f; border-bottom: 1px solid #e6e8eb; font-weight: 600; font-size: 0.75rem; text-transform: uppercase; }
</style>
@endsection

@section('vendor-script')
@vite(['resources/assets/vendor/libs/apex-charts/apexcharts.js'])
@endsection

@section('page-script')
<script>
document.addEventListener("DOMContentLoaded", function () {
    const statusEl = document.querySelector('#statusChart');
    if (statusEl) {
        new ApexCharts(statusEl, {
            chart: { height: 290, type: 'donut', fontFamily: 'Public Sans' },
            labels: ['Presupuestos', 'En Proceso', 'Finalizados'],
            series: [{{ $presupuestosPendientes }}, {{ $encargosActivos }}, {{ $encargosCompletados }}],
            colors: ['#ffab00', '#696cff', '#71dd37'],
            stroke: { width: 0 },
            legend: { position: 'bottom' },
            plotOptions: {
                pie: {
                    donut: {
                        size: '70%',
                        labels: {
                            show: true,
                            total: { show: true, label: 'TRABAJOS' }
                        }
                    }
                }
            }
        }).render();
    }

    @if($puedeVerFinanzas)
    const finEl = document.querySelector('#finanzasChart');
    if (finEl) {
        new ApexCharts(finEl, {
            chart: { height: 290, type: 'bar', toolbar: { show: false }, fontFamily: 'Public Sans' },
            series: [
                { name: 'Facturado (€)', data: @json($serieIngresos) },
                { name: 'Compras Stock (€)', data: @json($serieCompras) }
            ],
            xaxis: { categories: @json($serieMeses) },
            colors: ['#71dd37', '#ffab00'],
            plotOptions: { bar: { borderRadius: 4, columnWidth: '48%' } },
            dataLabels: { enabled: false },
            legend: { position: 'top' }
        }).render();
    }
    @endif
});
</script>
@endsection

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
    <!-- HEADER -->
    <div class="row align-items-center mb-4">
        <div class="col-md-6">
            <h4 class="fw-bold mb-1">
                <i class="ri-dashboard-3-line text-primary me-2"></i>
                {{ auth()->user()->empresa?->nombre ?? 'Panel de Operaciones' }}
            </h4>
            <p class="text-muted small mb-0">Resumen operativo y financiero al {{ date('d/m/Y H:i') }}</p>
        </div>
        <div class="col-md-6 text-md-end mt-3 mt-md-0 d-flex flex-wrap justify-content-md-end gap-2">
            @if($puedeVerCrm)
                <a href="{{ route('solicitudes.index') }}" class="btn btn-info text-white">
                    <i class="ri-customer-service-2-line me-1"></i> Leads CRM
                </a>
                <a href="{{ route('clientes.create') }}" class="btn btn-outline-primary">
                    <i class="ri-user-add-line me-1"></i> Cliente
                </a>
            @endif
            @if($puedeVerFinanzas)
                <a href="{{ route('facturas.create') }}" class="btn btn-success">
                    <i class="ri-file-add-line me-1"></i> Factura
                </a>
            @endif
            <a href="{{ route('trabajo.create') }}" class="btn btn-primary shadow-sm">
                <i class="ri-add-line me-1"></i> Nuevo Trabajo
            </a>
        </div>
    </div>

    <!-- ALERTAS DE INVENTARIO -->
    @if($materialesBajoStock->count() > 0)
    <div class="alert alert-danger d-flex align-items-center justify-content-between flex-wrap gap-2 mb-4" role="alert">
        <div>
            <i class="ri-error-warning-fill me-2"></i>
            <strong>Stock Crítico:</strong> Tienes {{ $materialesBajoStock->count() }} material(es) bajo el stock mínimo.
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('materiales.index') }}" class="btn btn-sm btn-light text-danger fw-bold">Ver Inventario</a>
            @if($puedeVerFinanzas)
                <a href="{{ route('compras.create') }}" class="btn btn-sm btn-danger fw-bold">Hacer Pedido a Proveedor</a>
            @endif
        </div>
    </div>
    @endif

    <!-- KPI FINANCIEROS (SOLO ROLES CON PERMISO) -->
    @if($puedeVerFinanzas)
    <div class="row g-4 mb-4">
        <div class="col-sm-6 col-xl-3">
            <div class="card card-pro card-accent-success h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div class="kpi-title text-success">Cobrado Real</div>
                        <i class="ri-money-euro-circle-line text-success fs-4"></i>
                    </div>
                    <h3 class="fw-bold mt-2 mb-0 text-success">{{ number_format($ingresosReales, 2) }} €</h3>
                    <small class="text-muted">Facturado este mes: {{ number_format($ingresosMesActual, 2) }} €</small>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="card card-pro card-accent-danger h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div class="kpi-title text-danger">Pendiente de Cobro</div>
                        <i class="ri-time-line text-danger fs-4"></i>
                    </div>
                    <h3 class="fw-bold mt-2 mb-0 text-danger">{{ number_format($ingresosPendientesCobro, 2) }} €</h3>
                    <small class="text-muted">Por aceptar en presup.: {{ number_format($dineroPendiente, 2) }} €</small>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="card card-pro card-accent-warning h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div class="kpi-title text-warning">Compras Recibidas</div>
                        <i class="ri-shopping-cart-2-line text-warning fs-4"></i>
                    </div>
                    <h3 class="fw-bold mt-2 mb-0">{{ number_format($gastosCompras, 2) }} €</h3>
                    <small class="text-muted">Este mes: {{ number_format($comprasMesActual, 2) }} €</small>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="card card-pro card-accent-primary h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div class="kpi-title text-primary">Balance Neto</div>
                        <i class="ri-scales-3-line text-primary fs-4"></i>
                    </div>
                    <h3 class="fw-bold mt-2 mb-0 {{ $beneficioNeto >= 0 ? 'text-primary' : 'text-danger' }}">
                        {{ number_format($beneficioNeto, 2) }} €
                    </h3>
                    <small class="text-muted">Cobrado menos compras de stock</small>
                </div>
            </div>
        </div>
    </div>
    @endif

    <!-- KPI OPERATIVOS Y CRM -->
    <div class="row g-4 mb-4">
        @if($puedeVerCrm)
        <div class="col-sm-6 col-xl-3">
            <div class="card card-pro card-accent-info h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div class="kpi-title text-info">Leads Activos CRM</div>
                        <i class="ri-customer-service-2-line text-info fs-4"></i>
                    </div>
                    <h3 class="fw-bold mt-2 mb-0">{{ $leadsActivos }}</h3>
                    <small class="text-muted">{{ $leadsNuevos }} nuevos · Valor est. {{ number_format($valorEmbudo, 0) }} €</small>
                </div>
            </div>
        </div>
        @endif

        <div class="col-sm-6 col-xl-3">
            <div class="card card-pro card-accent-primary h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div class="kpi-title">Encargos Activos</div>
                        <i class="ri-tools-line text-primary fs-4"></i>
                    </div>
                    <h3 class="fw-bold mt-2 mb-0">{{ $encargosActivos }}</h3>
                    <small class="text-muted">{{ $encargosCompletados }} finalizados / entregados</small>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="card card-pro card-accent-warning h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div class="kpi-title">Citas Pendientes</div>
                        <i class="ri-calendar-todo-line text-warning fs-4"></i>
                    </div>
                    <h3 class="fw-bold mt-2 mb-0">{{ $totalCitasPendientes }}</h3>
                    <small class="{{ $citasAtrasadas > 0 ? 'text-danger fw-bold' : 'text-muted' }}">
                        {{ $citasHoy->count() }} hoy · {{ $citasAtrasadas }} atrasadas
                    </small>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="card card-pro card-accent-success h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div class="kpi-title">Clientes / Materiales</div>
                        <i class="ri-archive-line text-success fs-4"></i>
                    </div>
                    <h3 class="fw-bold mt-2 mb-0">{{ $totalClientes }} <small class="fs-6 text-muted">cli.</small></h3>
                    <small class="text-muted">{{ $totalMateriales }} referencias en almacén</small>
                </div>
            </div>
        </div>
    </div>

    <!-- GRÁFICOS -->
    <div class="row g-4 mb-4">
        @if($puedeVerFinanzas)
        <div class="col-lg-8">
            <div class="card card-pro h-100">
                <div class="card-header py-3 border-bottom d-flex justify-content-between align-items-center">
                    <h5 class="mb-0 fw-bold">Facturación vs. Compras de Material (6 meses)</h5>
                </div>
                <div class="card-body">
                    <div id="finanzasChart"></div>
                </div>
            </div>
        </div>
        @endif

        <div class="{{ $puedeVerFinanzas ? 'col-lg-4' : 'col-lg-12' }}">
            <div class="card card-pro h-100">
                <div class="card-header py-3 border-bottom text-center">
                    <h5 class="mb-0 fw-bold">Estado de los Trabajos</h5>
                </div>
                <div class="card-body d-flex align-items-center justify-content-center">
                    <div id="statusChart" class="w-100"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- AGENDA Y RECORDATORIOS CRM -->
    <div class="row g-4 mb-4">
        <div class="{{ $puedeVerCrm ? 'col-lg-7' : 'col-lg-12' }}">
            <div class="card card-pro h-100">
                <div class="card-header d-flex justify-content-between align-items-center py-3 border-bottom">
                    <h5 class="mb-0 fw-bold">Agenda Operativa de Hoy</h5>
                    <a href="{{ route('citas.calendario') }}" class="btn btn-sm btn-outline-primary">Ver Calendario</a>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover table-pro align-middle mb-0">
                        <thead>
                            <tr>
                                <th class="ps-4">Hora</th>
                                <th>Vehículo / Trabajo</th>
                                <th>Cliente</th>
                                <th class="text-end pe-4">Acción</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($citasHoy as $c)
                            <tr>
                                <td class="ps-4 fw-bold text-primary">{{ \Carbon\Carbon::parse($c->hora_cita)->format('H:i') }}</td>
                                <td>
                                    <span class="d-block fw-bold text-dark">{{ $c->vehiculo->marca }} {{ $c->vehiculo->modelo }}</span>
                                    <small class="text-muted">{{ Str::limit($c->descripcion, 40) }}</small>
                                </td>
                                <td>{{ $c->vehiculo->cliente->nombre_mostrado }}</td>
                                <td class="text-end pe-4">
                                    <a href="{{ route('encargos.show', $c->id) }}" class="btn btn-sm btn-primary">Ver</a>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="4" class="text-center py-4 text-muted small">No hay recepciones programadas para hoy.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        @if($puedeVerCrm)
        <div class="col-lg-5">
            <div class="card card-pro h-100">
                <div class="card-header d-flex justify-content-between align-items-center py-3 border-bottom">
                    <h5 class="mb-0 fw-bold">Seguimientos CRM para Hoy</h5>
                    <a href="{{ route('solicitudes.index') }}" class="btn btn-sm btn-outline-info">Ver Embudo</a>
                </div>
                <div class="card-body">
                    @forelse($leadsSeguimientoHoy as $lead)
                        <div class="border rounded p-2 mb-2 d-flex justify-content-between align-items-center">
                            <div>
                                <strong>{{ $lead->nombre_contacto }}</strong>
                                <span class="badge bg-label-warning">{{ $lead->fecha_proximo_seguimiento->format('d/m') }}</span>
                                <br><small class="text-muted">{{ $lead->vehiculo_texto ?: $lead->servicio_solicitado }}</small>
                            </div>
                            <a href="{{ route('solicitudes.show', $lead->id) }}" class="btn btn-sm btn-primary">Abrir</a>
                        </div>
                    @empty
                    @endforelse

                    @forelse($recordatoriosCrm as $rec)
                        <div class="border rounded p-2 mb-2 d-flex justify-content-between align-items-center">
                            <div>
                                <strong>{{ $rec->cliente?->nombre_mostrado ?? $rec->solicitud?->nombre_contacto ?? 'Seguimiento' }}</strong>
                                <span class="badge bg-label-danger">{{ $rec->fecha_recordatorio->format('d/m') }}</span>
                                <br><small class="text-muted">{{ Str::limit($rec->resumen, 55) }}</small>
                            </div>
                            @if($rec->cliente_id)
                                <a href="{{ route('clientes.show', $rec->cliente_id) }}" class="btn btn-sm btn-primary">Ficha</a>
                            @elseif($rec->solicitud_id)
                                <a href="{{ route('solicitudes.show', $rec->solicitud_id) }}" class="btn btn-sm btn-primary">Lead</a>
                            @endif
                        </div>
                    @empty
                    @endforelse

                    @if($leadsSeguimientoHoy->isEmpty() && $recordatoriosCrm->isEmpty())
                        <p class="text-center text-muted py-4 mb-0 small">Sin seguimientos CRM vencidos para hoy.</p>
                    @endif
                </div>
            </div>
        </div>
        @endif
    </div>

    <!-- ÚLTIMOS ENCARGOS Y FACTURAS -->
    <div class="row g-4">
        <div class="{{ $puedeVerFinanzas ? 'col-md-6' : 'col-md-12' }}">
            <div class="card card-pro h-100">
                <div class="card-header py-3 border-bottom d-flex justify-content-between align-items-center">
                    <h5 class="mb-0 fw-bold">Últimos Encargos</h5>
                    <a href="{{ route('encargos.index') }}" class="text-primary small">Ver todos</a>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover table-pro mb-0">
                        <thead>
                            <tr>
                                <th class="ps-4">Fecha</th>
                                <th>Vehículo</th>
                                <th class="text-end pe-4">Estado</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($ultimosEncargos as $ue)
                            <tr>
                                <td class="ps-4 small">{{ $ue->created_at->format('d/m') }}</td>
                                <td><a href="{{ route('encargos.show', $ue->id) }}" class="fw-bold text-dark text-decoration-none">{{ $ue->vehiculo->marca }} {{ $ue->vehiculo->modelo }}</a></td>
                                <td class="text-end pe-4">
                                    <span class="badge bg-label-primary px-2 py-1 small">{{ strtoupper($ue->estado) }}</span>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        @if($puedeVerFinanzas)
        <div class="col-md-6">
            <div class="card card-pro h-100">
                <div class="card-header py-3 border-bottom d-flex justify-content-between align-items-center">
                    <h5 class="mb-0 fw-bold">Facturación Reciente</h5>
                    <a href="{{ route('facturas.index') }}" class="text-success small">Ver historial</a>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover table-pro mb-0">
                        <thead>
                            <tr>
                                <th class="ps-4">Factura</th>
                                <th>Cliente</th>
                                <th class="text-center">Estado</th>
                                <th class="text-end pe-4">Importe</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($ultimasFacturas as $f)
                            @php
                                $est = $f->estado ?: ($f->pagado ? 'pagada' : 'pendiente');
                                $estInfo = \App\Models\Factura::ESTADOS[$est] ?? ['label' => $est, 'color' => 'secondary'];
                            @endphp
                            <tr>
                                <td class="ps-4 fw-bold text-primary">{{ $f->codigo_mostrado }}</td>
                                <td>{{ $f->encargo->vehiculo->cliente->nombre_mostrado ?? 'N/A' }}</td>
                                <td class="text-center"><span class="badge bg-label-{{ $estInfo['color'] }}">{{ strtoupper($estInfo['label']) }}</span></td>
                                <td class="text-end pe-4 fw-bold text-dark">{{ number_format($f->importe_total, 2) }} €</td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="4" class="text-center py-4 text-muted small">No se han emitido facturas recientemente.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        @endif
    </div>
</div>
@endsection

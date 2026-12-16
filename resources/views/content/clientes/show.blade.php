@extends('layouts/contentNavbarLayout')

@section('title', 'Ficha 360° - ' . $cliente->nombre . ' ' . $cliente->apellido)

@section('content')
@php
  $encargos = $cliente->vehiculos->flatMap->encargos;
  $totalEncargos = $encargos->count();
  $encargosActivos = $encargos->whereIn('estado', ['Pendiente', 'En Taller', 'En Proceso'])->count();
  
  $facturas = $encargos->map(fn($e) => $e->factura)->filter();
  $totalFacturado = $facturas->sum('importe_total');
  $facturasPendientes = $facturas->where('pagado', false);
  $totalPendiente = $facturasPendientes->sum('importe_total');
  
  $cleanPhone = preg_replace('/[^0-9]/', '', $cliente->telefono);
@endphp

<div class="container-xxl flex-grow-1 container-p-y">
  <!-- Header con Breadcrumb y Acciones -->
  <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
    <div>
      <h4 class="fw-bold mb-1">
        <span class="text-muted fw-light">CRM Clientes /</span> Ficha 360°
      </h4>
      <p class="text-muted small mb-0">Gestión unificada de contactos, trabajos, bienes y facturación de {{ $cliente->nombre }} {{ $cliente->apellido }}</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
      @if($cliente->telefono)
      <a href="https://wa.me/{{ $cleanPhone }}" target="_blank" class="btn btn-outline-success">
        <i class="ri-whatsapp-line me-1"></i> WhatsApp
      </a>
      @endif
      <a href="{{ route('trabajo.create') }}?cliente_id={{ $cliente->id }}" class="btn btn-primary">
        <i class="ri-add-line me-1"></i> Nuevo Encargo
      </a>
      <a href="{{ route('clientes.edit', $cliente->id) }}" class="btn btn-outline-primary">
        <i class="ri-pencil-line me-1"></i> Editar Cliente
      </a>
      <a href="{{ route('clientes.index') }}" class="btn btn-outline-secondary">
        <i class="ri-arrow-left-line me-1"></i> Volver
      </a>
    </div>
  </div>

  <!-- Métricas Rápidas 360° -->
  <div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
      <div class="card card-border-shadow-primary h-100">
        <div class="card-body d-flex justify-content-between align-items-center">
          <div>
            <span class="d-block text-muted small fw-bold text-uppercase">Facturación Total</span>
            <h4 class="mb-0 fw-bold text-primary">€ {{ number_format($totalFacturado, 2) }}</h4>
          </div>
          <div class="avatar bg-label-primary p-2 rounded">
            <i class="ri-money-euro-box-line fs-3"></i>
          </div>
        </div>
      </div>
    </div>
    
    <div class="col-6 col-md-3">
      <div class="card card-border-shadow-warning h-100">
        <div class="card-body d-flex justify-content-between align-items-center">
          <div>
            <span class="d-block text-muted small fw-bold text-uppercase">Cobros Pendientes</span>
            <h4 class="mb-0 fw-bold text-warning">€ {{ number_format($totalPendiente, 2) }}</h4>
            <small class="text-muted">{{ $facturasPendientes->count() }} factura(s)</small>
          </div>
          <div class="avatar bg-label-warning p-2 rounded">
            <i class="ri-time-line fs-3"></i>
          </div>
        </div>
      </div>
    </div>

    <div class="col-6 col-md-3">
      <div class="card card-border-shadow-info h-100">
        <div class="card-body d-flex justify-content-between align-items-center">
          <div>
            <span class="d-block text-muted small fw-bold text-uppercase">Trabajos Totales</span>
            <h4 class="mb-0 fw-bold text-info">{{ $totalEncargos }}</h4>
            <small class="text-muted">{{ $encargosActivos }} en proceso</small>
          </div>
          <div class="avatar bg-label-info p-2 rounded">
            <i class="ri-task-line fs-3"></i>
          </div>
        </div>
      </div>
    </div>

    <div class="col-6 col-md-3">
      <div class="card card-border-shadow-success h-100">
        <div class="card-body d-flex justify-content-between align-items-center">
          <div>
            <span class="d-block text-muted small fw-bold text-uppercase">Bienes / Equipos</span>
            <h4 class="mb-0 fw-bold text-success">{{ $cliente->vehiculos->count() }}</h4>
            <small class="text-muted">Registrados</small>
          </div>
          <div class="avatar bg-label-success p-2 rounded">
            <i class="ri-box-3-line fs-3"></i>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="row">
    <!-- Sidebar Izquierdo: Información del Cliente -->
    <div class="col-xl-4 col-lg-5 col-md-5 mb-4">
      <div class="card mb-4">
        <div class="card-body text-center">
          <div class="avatar avatar-xl mx-auto mb-3">
            <span class="avatar-initial rounded-circle bg-label-primary fs-2 fw-bold">
              {{ strtoupper(substr($cliente->nombre, 0, 1)) }}{{ strtoupper(substr($cliente->apellido, 0, 1)) }}
            </span>
          </div>
          <h4 class="mb-1 fw-bold">{{ $cliente->nombre }} {{ $cliente->apellido }}</h4>
          <span class="badge bg-label-primary px-3 py-1 rounded-pill mb-3">Cliente Verificado</span>

          <div class="border-top pt-3 text-start">
            <h6 class="fw-bold mb-3">Información de Contacto</h6>
            <ul class="list-unstyled mb-0">
              <li class="mb-3 d-flex align-items-center">
                <i class="ri-phone-line text-primary me-2 fs-5"></i>
                <div>
                  <small class="d-block text-muted">Teléfono principal</small>
                  <a href="tel:{{ $cleanPhone }}" class="fw-bold text-dark text-decoration-none">{{ $cliente->telefono }}</a>
                </div>
              </li>
              <li class="mb-3 d-flex align-items-center">
                <i class="ri-mail-line text-primary me-2 fs-5"></i>
                <div>
                  <small class="d-block text-muted">Correo Electrónico</small>
                  @if($cliente->correo)
                  <a href="mailto:{{ $cliente->correo }}" class="fw-bold text-dark text-decoration-none">{{ $cliente->correo }}</a>
                  @else
                  <span class="text-muted small">No especificado</span>
                  @endif
                </div>
              </li>
              <li class="mb-2 d-flex align-items-center">
                <i class="ri-calendar-event-line text-primary me-2 fs-5"></i>
                <div>
                  <small class="d-block text-muted">Fecha de Alta</small>
                  <span class="fw-bold text-dark">{{ $cliente->created_at ? $cliente->created_at->format('d/m/Y') : 'N/A' }}</span>
                </div>
              </li>
            </ul>
          </div>
        </div>
      </div>
    </div>

    <!-- Area Principal: Tabs Unificados -->
    <div class="col-xl-8 col-lg-7 col-md-7">
      <div class="nav-align-top mb-4">
        <ul class="nav nav-tabs nav-fill" role="tablist">
          <li class="nav-item">
            <button type="button" class="nav-link active" role="tab" data-bs-toggle="tab" data-bs-target="#tab-encargos" aria-controls="tab-encargos" aria-selected="true">
              <i class="ri-task-line me-1"></i> Trabajos / Encargos ({{ $totalEncargos }})
            </button>
          </li>
          <li class="nav-item">
            <button type="button" class="nav-link" role="tab" data-bs-toggle="tab" data-bs-target="#tab-bienes" aria-controls="tab-bienes" aria-selected="false">
              <i class="ri-box-3-line me-1"></i> Bienes & Equipos ({{ $cliente->vehiculos->count() }})
            </button>
          </li>
          <li class="nav-item">
            <button type="button" class="nav-link" role="tab" data-bs-toggle="tab" data-bs-target="#tab-facturas" aria-controls="tab-facturas" aria-selected="false">
              <i class="ri-file-text-line me-1"></i> Facturación ({{ $facturas->count() }})
            </button>
          </li>
        </ul>

        <div class="tab-content border border-top-0 rounded-bottom p-0">
          <!-- Tab 1: Historial de Encargos -->
          <div class="tab-pane fade show active p-3" id="tab-encargos" role="tabpanel">
            @if($encargos->count() > 0)
            <div class="table-responsive">
              <table class="table table-hover align-middle">
                <thead>
                  <tr>
                    <th>Ref / Fecha</th>
                    <th>Bien / Equipo</th>
                    <th>Descripción</th>
                    <th class="text-center">Estado</th>
                    <th class="text-end">Facturado</th>
                    <th class="text-center">Acciones</th>
                  </tr>
                </thead>
                <tbody>
                  @foreach($encargos->sortByDesc('created_at') as $encargo)
                  <tr>
                    <td>
                      <strong class="text-primary">#{{ $encargo->id }}</strong><br>
                      <small class="text-muted">{{ $encargo->created_at->format('d/m/Y') }}</small>
                    </td>
                    <td>
                      <span class="fw-bold">{{ $encargo->vehiculo->marca }} {{ $encargo->vehiculo->modelo }}</span><br>
                      <small class="text-muted">({{ $encargo->vehiculo->matricula }})</small>
                    </td>
                    <td>
                      <span class="d-inline-block text-truncate" style="max-width: 180px;" title="{{ $encargo->descripcion }}">
                        {{ $encargo->descripcion }}
                      </span>
                    </td>
                    <td class="text-center">
                      @php
                        $badge = match($encargo->estado) {
                          'Entregado' => 'success',
                          'Cancelado' => 'danger',
                          'En Taller', 'En Proceso' => 'primary',
                          default => 'warning'
                        };
                      @endphp
                      <span class="badge bg-label-{{ $badge }}">{{ $encargo->estado }}</span>
                    </td>
                    <td class="text-end fw-bold">
                      @if($encargo->factura)
                        € {{ number_format($encargo->factura->importe_total, 2) }}
                      @else
                        <span class="text-muted small">Sin facturar</span>
                      @endif
                    </td>
                    <td class="text-center">
                      <div class="d-flex justify-content-center gap-1">
                        <a href="{{ route('encargos.show', $encargo->id) }}" class="btn btn-sm btn-outline-primary" title="Ver detalle de trabajo">
                          <i class="ri-eye-line"></i>
                        </a>
                        @if($encargo->factura)
                        <a href="{{ route('facturas.imprimir', $encargo->factura->id) }}" class="btn btn-sm btn-outline-info" target="_blank" title="Imprimir PDF">
                          <i class="ri-printer-line"></i>
                        </a>
                        @endif
                      </div>
                    </td>
                  </tr>
                  @endforeach
                </tbody>
              </table>
            </div>
            @else
            <div class="text-center py-4 text-muted">
              <i class="ri-task-line display-4 text-muted mb-2"></i>
              <p>Este cliente aún no tiene encargos registrados.</p>
              <a href="{{ route('trabajo.create') }}?cliente_id={{ $cliente->id }}" class="btn btn-sm btn-primary">
                <i class="ri-add-line me-1"></i> Registrar Primer Encargo
              </a>
            </div>
            @endif
          </div>

          <!-- Tab 2: Bienes & Equipos -->
          <div class="tab-pane fade p-3" id="tab-bienes" role="tabpanel">
            @if($cliente->vehiculos->count() > 0)
            <div class="row g-3">
              @foreach($cliente->vehiculos as $b)
              <div class="col-md-6">
                <div class="card border shadow-none">
                  <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                      <div>
                        <h6 class="fw-bold mb-1">{{ $b->marca }} {{ $b->modelo }}</h6>
                        <span class="badge bg-label-secondary">Ref / Matrícula: {{ $b->matricula }}</span>
                      </div>
                      <a href="{{ route('trabajo.create') }}?vehiculo_id={{ $b->id }}" class="btn btn-sm btn-outline-primary" title="Nuevo Trabajo para este Bien">
                        <i class="ri-add-line me-1"></i> Crear Trabajo
                      </a>
                    </div>
                    <p class="text-muted small mb-0">
                      <i class="ri-history-line me-1"></i> {{ $b->encargos->count() }} encargo(s) realizados a este bien
                    </p>
                  </div>
                </div>
              </div>
              @endforeach
            </div>
            @else
            <div class="text-center py-4 text-muted">
              <i class="ri-box-3-line display-4 text-muted mb-2"></i>
              <p>No hay bienes o equipos registrados a nombre de este cliente.</p>
              <a href="{{ route('vehiculos.create') }}" class="btn btn-sm btn-primary">
                <i class="ri-add-line me-1"></i> Registrar Bien / Equipo
              </a>
            </div>
            @endif
          </div>

          <!-- Tab 3: Facturas -->
          <div class="tab-pane fade p-3" id="tab-facturas" role="tabpanel">
            @if($facturas->count() > 0)
            <div class="table-responsive">
              <table class="table table-hover align-middle">
                <thead>
                  <tr>
                    <th>Número Factura</th>
                    <th>Fecha</th>
                    <th class="text-center">Estado</th>
                    <th class="text-end">Importe Total</th>
                    <th class="text-center">Imprimir / PDF</th>
                  </tr>
                </thead>
                <tbody>
                  @foreach($facturas->sortByDesc('created_at') as $f)
                  <tr>
                    <td><strong class="text-primary">FAC-{{ str_pad($f->id, 6, "0", STR_PAD_LEFT) }}</strong></td>
                    <td>{{ $f->created_at->format('d/m/Y') }}</td>
                    <td class="text-center">
                      @if($f->pagado)
                      <span class="badge bg-label-success"><i class="ri-checkbox-circle-line me-1"></i> PAGADO</span>
                      @else
                      <span class="badge bg-label-warning"><i class="ri-time-line me-1"></i> PENDIENTE</span>
                      @endif
                    </td>
                    <td class="text-end fw-bold">€ {{ number_format($f->importe_total, 2) }}</td>
                    <td class="text-center">
                      <a href="{{ route('facturas.imprimir', $f->id) }}" class="btn btn-sm btn-outline-info" target="_blank">
                        <i class="ri-printer-line me-1"></i> PDF
                      </a>
                    </td>
                  </tr>
                  @endforeach
                </tbody>
              </table>
            </div>
            @else
            <div class="text-center py-4 text-muted">
              <i class="ri-file-text-line display-4 text-muted mb-2"></i>
              <p>No se han emitido facturas para este cliente aún.</p>
            </div>
            @endif
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
@endsection

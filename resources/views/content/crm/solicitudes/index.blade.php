@extends('layouts/contentNavbarLayout')

@section('title', 'CRM - Solicitudes y Leads')

@section('content')
  <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
    <div>
      <h4 class="fw-bold mb-1">CRM Comercial · Solicitudes de Presupuesto</h4>
      <p class="text-muted small mb-0">Gestiona consultas entrantes (WhatsApp, teléfono, web y concesionarios) antes de que entren al taller.</p>
    </div>
    <div class="d-flex align-items-center gap-2">
      @if($seguimientosHoy > 0)
        <span class="badge bg-label-warning py-2 px-3">
          <i class="ri-alarm-warning-line me-1"></i> {{ $seguimientosHoy }} seguimiento(s) para hoy o atrasados
        </span>
      @endif
      <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalNuevaSolicitud">
        <i class="ri-add-line me-1"></i> Nueva Solicitud / Lead
      </button>
    </div>
  </div>

  @if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
  @endif
  @if($errors->any())
    <div class="alert alert-danger">
      <ul class="mb-0">
        @foreach($errors->all() as $error)
          <li>{{ $error }}</li>
        @endforeach
      </ul>
    </div>
  @endif

  <!-- Tarjetas resumen del embudo -->
  <div class="row g-3 mb-4">
    @foreach(\App\Models\SolicitudPresupuesto::ETAPAS as $key => $info)
      @php
        $stat = $conteosPorEtapa->get($key);
        $count = $stat->total ?? 0;
        $valor = $stat->valor ?? 0;
      @endphp
      <div class="col-6 col-md">
        <a href="{{ route('solicitudes.index', ['etapa' => $key, 'search' => $search]) }}" class="text-decoration-none">
          <div class="card h-100 {{ $etapa === $key ? 'border border-' . $info['color'] : '' }}">
            <div class="card-body">
              <span class="badge bg-label-{{ $info['color'] }} mb-2">{{ $info['label'] }}</span>
              <h4 class="mb-0 fw-bold">{{ $count }}</h4>
              <small class="text-muted">€ {{ number_format($valor, 2) }}</small>
            </div>
          </div>
        </a>
      </div>
    @endforeach
  </div>

  <div class="card">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2 border-bottom">
      <div class="d-flex flex-wrap gap-1">
        <a href="{{ route('solicitudes.index', ['search' => $search]) }}"
          class="btn btn-sm {{ !$etapa ? 'btn-primary' : 'btn-outline-primary' }}">Todos</a>
        @foreach(\App\Models\SolicitudPresupuesto::ETAPAS as $key => $info)
          <a href="{{ route('solicitudes.index', ['etapa' => $key, 'search' => $search]) }}"
            class="btn btn-sm {{ $etapa === $key ? 'btn-' . $info['color'] : 'btn-outline-secondary' }}">
            {{ $info['label'] }}
          </a>
        @endforeach
      </div>

      <form method="GET" action="{{ route('solicitudes.index') }}" class="d-flex gap-2">
        @if($etapa)
          <input type="hidden" name="etapa" value="{{ $etapa }}">
        @endif
        <input type="text" name="search" class="form-control form-control-sm" placeholder="Buscar contacto, coche..." value="{{ $search }}">
        <button type="submit" class="btn btn-sm btn-outline-primary">Buscar</button>
      </form>
    </div>

    <div class="table-responsive text-nowrap">
      <table class="table table-hover align-middle">
        <thead class="table-light">
          <tr>
            <th>Contacto</th>
            <th>Vehículo / Servicio</th>
            <th>Canal</th>
            <th class="text-end">Estimado</th>
            <th>Seguimiento</th>
            <th class="text-center">Etapa</th>
            <th class="text-center">Acciones</th>
          </tr>
        </thead>
        <tbody>
          @forelse($solicitudes as $sol)
            @php
              $etapaInfo = \App\Models\SolicitudPresupuesto::ETAPAS[$sol->etapa] ?? ['label' => $sol->etapa, 'color' => 'secondary'];
            @endphp
            <tr>
              <td>
                <a href="{{ route('solicitudes.show', $sol->id) }}" class="fw-bold text-heading text-decoration-none">
                  {{ $sol->nombre_contacto }}
                </a>
                <br><small class="text-muted">{{ $sol->telefono ?? $sol->correo ?? 'Sin contacto' }}</small>
              </td>
              <td>
                <span class="fw-semibold">{{ $sol->vehiculo_texto ?: 'Sin vehículo indicado' }}</span>
                <br><small class="text-muted">{{ \App\Models\SolicitudPresupuesto::SERVICIOS[$sol->servicio_solicitado] ?? $sol->servicio_solicitado }}</small>
              </td>
              <td>
                <span class="badge bg-label-dark">{{ \App\Models\SolicitudPresupuesto::CANALES[$sol->canal_origen] ?? $sol->canal_origen }}</span>
              </td>
              <td class="text-end fw-bold">
                {{ $sol->importe_estimado !== null ? '€ ' . number_format($sol->importe_estimado, 2) : '—' }}
              </td>
              <td>
                @if($sol->fecha_proximo_seguimiento)
                  <span class="badge bg-label-{{ $sol->fecha_proximo_seguimiento->isPast() && !in_array($sol->etapa, ['ganado', 'perdido']) ? 'danger' : 'info' }}">
                    {{ $sol->fecha_proximo_seguimiento->format('d/m/Y') }}
                  </span>
                @else
                  <span class="text-muted small">—</span>
                @endif
              </td>
              <td class="text-center">
                <span class="badge bg-label-{{ $etapaInfo['color'] }}">{{ $etapaInfo['label'] }}</span>
              </td>
              <td class="text-center">
                <div class="d-flex justify-content-center gap-1">
                  <a href="{{ route('solicitudes.show', $sol->id) }}" class="btn btn-sm btn-primary">
                    <i class="ri-eye-line me-1"></i> Abrir
                  </a>
                  <form action="{{ route('solicitudes.destroy', $sol->id) }}" method="POST" onsubmit="return confirm('¿Eliminar esta solicitud?')">
                    @csrf @method('DELETE')
                    <button type="submit" class="btn btn-sm btn-danger" title="Eliminar solicitud">
                      <i class="ri-delete-bin-line me-1"></i> Eliminar
                    </button>
                  </form>
                </div>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="7" class="text-center py-4 text-muted">
                No hay solicitudes registradas aún. Pulsa <strong>Nueva Solicitud / Lead</strong> para empezar.
              </td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>

    @if($solicitudes->hasPages())
      <div class="card-footer d-flex justify-content-center">
        {{ $solicitudes->appends(['etapa' => $etapa, 'search' => $search])->links() }}
      </div>
    @endif
  </div>

  <!-- MODAL NUEVA SOLICITUD -->
  <div class="modal fade" id="modalNuevaSolicitud" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header border-bottom">
          <h5 class="modal-title fw-bold">Registrar Nueva Solicitud / Lead</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <form action="{{ route('solicitudes.store') }}" method="POST">
          @csrf
          <div class="modal-body">
            <div class="row g-3">
              <div class="col-md-6">
                <label class="form-label fw-bold">Cliente ya existente (opcional)</label>
                <select name="cliente_id" class="form-select">
                  <option value="">— Contacto nuevo —</option>
                  @foreach($clientes as $c)
                    <option value="{{ $c->id }}">{{ $c->nombre_mostrado }} ({{ $c->telefono }})</option>
                  @endforeach
                </select>
              </div>
              <div class="col-md-6">
                <label class="form-label fw-bold">Nombre de Contacto *</label>
                <input type="text" name="nombre_contacto" class="form-control" placeholder="Ej: Carlos López" required>
              </div>
              <div class="col-md-4">
                <label class="form-label fw-bold">Teléfono</label>
                <input type="text" name="telefono" class="form-control" placeholder="600123456">
              </div>
              <div class="col-md-4">
                <label class="form-label fw-bold">Correo</label>
                <input type="email" name="correo" class="form-control" placeholder="cliente@correo.com">
              </div>
              <div class="col-md-4">
                <label class="form-label fw-bold">Canal de Entrada *</label>
                <select name="canal_origen" class="form-select" required>
                  @foreach(\App\Models\SolicitudPresupuesto::CANALES as $key => $label)
                    <option value="{{ $key }}">{{ $label }}</option>
                  @endforeach
                </select>
              </div>
              <div class="col-md-6">
                <label class="form-label fw-bold">Vehículo / Pieza</label>
                <input type="text" name="vehiculo_texto" class="form-control" placeholder="Ej: VW Golf VII / Asiento conductor">
              </div>
              <div class="col-md-6">
                <label class="form-label fw-bold">Servicio Solicitado *</label>
                <select name="servicio_solicitado" class="form-select" required>
                  @foreach(\App\Models\SolicitudPresupuesto::SERVICIOS as $key => $label)
                    <option value="{{ $key }}">{{ $label }}</option>
                  @endforeach
                </select>
              </div>
              <div class="col-md-6">
                <label class="form-label fw-bold">Importe Estimado (€)</label>
                <input type="number" step="0.01" min="0" name="importe_estimado" class="form-control" placeholder="250.00">
              </div>
              <div class="col-md-6">
                <label class="form-label fw-bold">Próximo Seguimiento</label>
                <input type="date" name="fecha_proximo_seguimiento" class="form-control">
              </div>
              <div class="col-12">
                <label class="form-label fw-bold">Descripción del trabajo solicitado *</label>
                <textarea name="descripcion" rows="3" class="form-control" placeholder="Detalles, tela preferida, estado actual..." required></textarea>
              </div>
            </div>
          </div>
          <div class="modal-footer border-top">
            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
            <button type="submit" class="btn btn-primary">Guardar Solicitud</button>
          </div>
        </form>
      </div>
    </div>
  </div>
@endsection

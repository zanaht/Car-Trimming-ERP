@extends('layouts/contentNavbarLayout')

@section('title', 'Solicitud #' . $solicitud->id . ' - ' . $solicitud->nombre_contacto)

@section('content')
  <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
      <h4 class="fw-bold mb-1">
        <span class="text-muted fw-light">CRM / Solicitudes /</span> #{{ $solicitud->id }} · {{ $solicitud->nombre_contacto }}
      </h4>
      <p class="text-muted small mb-0">
        Recibida el {{ $solicitud->created_at->format('d/m/Y H:i') }} vía
        <strong>{{ \App\Models\SolicitudPresupuesto::CANALES[$solicitud->canal_origen] ?? $solicitud->canal_origen }}</strong>
      </p>
    </div>
    <a href="{{ route('solicitudes.index') }}" class="btn btn-outline-secondary">
      <i class="ri-arrow-left-line me-1"></i> Volver al Embudo
    </a>
  </div>

  @if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
  @endif
  @if(session('info'))
    <div class="alert alert-info">{{ session('info') }}</div>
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

  <div class="row g-4">
    <!-- Columna Izquierda: Datos + Estado + Conversión -->
    <div class="col-lg-5">
      <div class="card mb-4">
        <div class="card-header border-bottom d-flex justify-content-between align-items-center">
          <h6 class="mb-0 fw-bold">Datos del Lead</h6>
          @php
            $etapaInfo = \App\Models\SolicitudPresupuesto::ETAPAS[$solicitud->etapa] ?? ['label' => $solicitud->etapa, 'color' => 'secondary'];
          @endphp
          <span class="badge bg-label-{{ $etapaInfo['color'] }}">{{ $etapaInfo['label'] }}</span>
        </div>
        <div class="card-body pt-3">
          <p class="mb-2"><strong>Contacto:</strong> {{ $solicitud->nombre_contacto }}</p>
          <p class="mb-2"><strong>Teléfono:</strong> {{ $solicitud->telefono ?? '—' }}</p>
          <p class="mb-2"><strong>Correo:</strong> {{ $solicitud->correo ?? '—' }}</p>
          <p class="mb-2"><strong>Vehículo / Pieza:</strong> {{ $solicitud->vehiculo_texto ?? '—' }}</p>
          <p class="mb-2"><strong>Servicio:</strong> {{ \App\Models\SolicitudPresupuesto::SERVICIOS[$solicitud->servicio_solicitado] ?? $solicitud->servicio_solicitado }}</p>
          <p class="mb-3"><strong>Descripción:</strong><br>{{ $solicitud->descripcion }}</p>

          @if($solicitud->cliente)
            <a href="{{ route('clientes.show', $solicitud->cliente->id) }}" class="btn btn-sm btn-outline-primary">
              <i class="ri-user-search-line me-1"></i> Ver Ficha del Cliente
            </a>
          @endif
        </div>
      </div>

      <!-- Actualizar etapa y seguimiento -->
      <div class="card mb-4">
        <div class="card-header border-bottom">
          <h6 class="mb-0 fw-bold">Actualizar Estado y Seguimiento</h6>
        </div>
        <div class="card-body pt-3">
          <form action="{{ route('solicitudes.etapa', $solicitud->id) }}" method="POST">
            @csrf @method('PATCH')
            <div class="mb-3">
              <label class="form-label fw-bold">Etapa</label>
              <select name="etapa" class="form-select">
                @foreach(\App\Models\SolicitudPresupuesto::ETAPAS as $key => $info)
                  <option value="{{ $key }}" @selected($solicitud->etapa === $key)>{{ $info['label'] }}</option>
                @endforeach
              </select>
            </div>
            <div class="row g-2 mb-3">
              <div class="col-6">
                <label class="form-label fw-bold">Estimado (€)</label>
                <input type="number" step="0.01" min="0" name="importe_estimado" class="form-control" value="{{ $solicitud->importe_estimado }}">
              </div>
              <div class="col-6">
                <label class="form-label fw-bold">Próx. Seguimiento</label>
                <input type="date" name="fecha_proximo_seguimiento" class="form-control" value="{{ $solicitud->fecha_proximo_seguimiento?->format('Y-m-d') }}">
              </div>
            </div>
            <div class="mb-3">
              <label class="form-label fw-bold">Motivo de pérdida (si aplica)</label>
              <input type="text" name="motivo_perdida" class="form-control" value="{{ $solicitud->motivo_perdida }}" placeholder="Ej: Precio, plazo, no responde">
            </div>
            <button type="submit" class="btn btn-primary w-100">Guardar Estado</button>
          </form>
        </div>
      </div>

      <!-- Conversión directa a Taller -->
      <div class="card border-success">
        <div class="card-header border-bottom bg-label-success">
          <h6 class="mb-0 fw-bold text-success"><i class="ri-magic-line me-1"></i> Convertir en Cliente y Encargo</h6>
        </div>
        <div class="card-body pt-3">
          @if($solicitud->encargo_id)
            <p class="mb-3">Este lead ya se convirtió en el encargo <strong>#{{ $solicitud->encargo_id }}</strong>.</p>
            <a href="{{ route('encargos.show', $solicitud->encargo_id) }}" class="btn btn-success w-100">
              Ir al Encargo #{{ $solicitud->encargo_id }}
            </a>
          @else
            <form action="{{ route('solicitudes.convertir', $solicitud->id) }}" method="POST">
              @csrf
              <div class="row g-2 mb-3">
                <div class="col-6">
                  <label class="form-label fw-bold">Marca *</label>
                  <input type="text" name="marca" class="form-control" placeholder="Volkswagen" required>
                </div>
                <div class="col-6">
                  <label class="form-label fw-bold">Modelo *</label>
                  <input type="text" name="modelo" class="form-control" placeholder="Golf VII" required>
                </div>
                <div class="col-6">
                  <label class="form-label fw-bold">Matrícula / Ref *</label>
                  <input type="text" name="matricula" class="form-control" placeholder="1234ABC" required>
                </div>
                <div class="col-6">
                  <label class="form-label fw-bold">Presupuesto inicial (€)</label>
                  <input type="number" step="0.01" min="0" name="precio_estimado" class="form-control" value="{{ $solicitud->importe_estimado }}">
                </div>
              </div>
              <button type="submit" class="btn btn-success w-100">
                <i class="ri-check-double-line me-1"></i> Crear Cliente, Vehículo y Encargo
              </button>
            </form>
          @endif
        </div>
      </div>
    </div>

    <!-- Columna Derecha: Historial de Seguimiento CRM -->
    <div class="col-lg-7">
      <div class="card">
        <div class="card-header border-bottom">
          <h6 class="mb-0 fw-bold">Historial de Interacciones y Seguimiento</h6>
        </div>
        <div class="card-body pt-3">
          <form action="{{ route('interacciones.store') }}" method="POST" class="mb-4 p-3 border rounded">
            @csrf
            <input type="hidden" name="solicitud_id" value="{{ $solicitud->id }}">
            <div class="row g-2">
              <div class="col-md-4">
                <select name="tipo" class="form-select" required>
                  @foreach(\App\Models\InteraccionCrm::TIPOS as $key => $info)
                    <option value="{{ $key }}">{{ $info['label'] }}</option>
                  @endforeach
                </select>
              </div>
              <div class="col-md-4">
                <input type="date" name="fecha_recordatorio" class="form-control" title="Recordatorio opcional">
              </div>
              <div class="col-md-4">
                <button type="submit" class="btn btn-primary w-100">Registrar Seguimiento</button>
              </div>
              <div class="col-12 mt-2">
                <textarea name="resumen" rows="2" class="form-control" placeholder="Ej: Enviado presupuesto por WhatsApp con muestras de alcántara..." required></textarea>
              </div>
            </div>
          </form>

          @forelse($solicitud->interacciones as $interaccion)
            @php
              $meta = \App\Models\InteraccionCrm::TIPOS[$interaccion->tipo] ?? \App\Models\InteraccionCrm::TIPOS['nota'];
            @endphp
            <div class="border rounded p-3 mb-2 d-flex justify-content-between align-items-start gap-2">
              <div>
                <div class="d-flex align-items-center gap-2 mb-1">
                  <span class="badge bg-label-{{ $meta['color'] }}">
                    <i class="{{ $meta['icon'] }} me-1"></i>{{ $meta['label'] }}
                  </span>
                  <small class="text-muted">{{ $interaccion->created_at->format('d/m/Y H:i') }} · {{ $interaccion->autor?->name ?? 'Sistema' }}</small>
                  @if($interaccion->fecha_recordatorio)
                    <span class="badge bg-label-{{ $interaccion->completada ? 'success' : 'warning' }}">
                      Recordatorio: {{ $interaccion->fecha_recordatorio->format('d/m/Y') }}
                    </span>
                  @endif
                </div>
                <p class="mb-0">{{ $interaccion->resumen }}</p>
              </div>
              <div class="d-flex gap-1">
                @if($interaccion->fecha_recordatorio)
                  <form action="{{ route('interacciones.toggle', $interaccion->id) }}" method="POST">
                    @csrf @method('PATCH')
                    <button type="submit" class="btn btn-sm btn-{{ $interaccion->completada ? 'secondary' : 'success' }}" title="{{ $interaccion->completada ? 'Reabrir' : 'Marcar como completado' }}">
                      <i class="ri-check-line me-1"></i> {{ $interaccion->completada ? 'Hecho' : 'Completar' }}
                    </button>
                  </form>
                @endif
                <form action="{{ route('interacciones.destroy', $interaccion->id) }}" method="POST" onsubmit="return confirm('¿Eliminar este seguimiento?')">
                  @csrf @method('DELETE')
                  <button type="submit" class="btn btn-sm btn-danger" title="Eliminar seguimiento">
                    <i class="ri-delete-bin-line me-1"></i> Eliminar
                  </button>
                </form>
              </div>
            </div>
          @empty
            <p class="text-center text-muted py-4 mb-0">Sin interacciones registradas aún para esta solicitud.</p>
          @endforelse
        </div>
      </div>
    </div>
  </div>
@endsection

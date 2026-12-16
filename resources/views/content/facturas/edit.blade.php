@extends('layouts/contentNavbarLayout')

@section('title', 'Factura ' . $factura->codigo_mostrado)

@section('content')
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

  <div class="row g-4">
    <div class="col-lg-8">
      <div class="card">
        <div class="card-header border-bottom d-flex justify-content-between align-items-center">
          <div>
            <h5 class="mb-0">Factura {{ $factura->codigo_mostrado }}</h5>
            <small class="text-muted">
              Cliente: <strong>{{ $factura->encargo->vehiculo->cliente->nombre_mostrado }}</strong> ·
              {{ $factura->encargo->vehiculo->marca }} {{ $factura->encargo->vehiculo->modelo }}
            </small>
          </div>
          <a href="{{ route('facturas.imprimir', $factura->id) }}" target="_blank" class="btn btn-sm btn-info">
            <i class="ri-printer-line me-1"></i> Imprimir PDF
          </a>
        </div>
        <div class="card-body pt-4">
          <form action="{{ route('facturas.update', $factura->id) }}" method="POST">
            @csrf @method('PUT')

            <div class="row g-3 mb-4">
              <div class="col-md-4">
                <label class="form-label fw-bold">Tipo</label>
                <select name="tipo" class="form-select">
                  <option value="ordinaria" @selected($factura->tipo === 'ordinaria')>Ordinaria</option>
                  <option value="proforma" @selected($factura->tipo === 'proforma')>Proforma</option>
                  <option value="rectificativa" @selected($factura->tipo === 'rectificativa')>Rectificativa</option>
                </select>
              </div>
              <div class="col-md-4">
                <label class="form-label fw-bold">Fecha Emisión</label>
                <input type="date" name="fecha_emision" class="form-control" value="{{ ($factura->fecha_emision ?? $factura->created_at)->format('Y-m-d') }}">
              </div>
              <div class="col-md-4">
                <label class="form-label fw-bold">Vencimiento</label>
                <input type="date" name="fecha_vencimiento" class="form-control" value="{{ $factura->fecha_vencimiento?->format('Y-m-d') }}">
              </div>
            </div>

            @include('content.economico._lineas_builder', [
              'lineas' => $factura->lineas,
              'materiales' => $materiales,
              'ivaDefecto' => $ivaDefecto,
            ])

            <div class="mb-3">
              <label class="form-label fw-bold">Notas</label>
              <textarea name="notas" rows="2" class="form-control">{{ $factura->notas }}</textarea>
            </div>

            <div class="d-flex justify-content-between">
              <a href="{{ route('facturas.index') }}" class="btn btn-outline-secondary">Volver</a>
              <button type="submit" class="btn btn-primary">Guardar Factura</button>
            </div>
          </form>
        </div>
      </div>
    </div>

    <!-- Columna Derecha: Señales y Pagos Parciales -->
    <div class="col-lg-4">
      <div class="card mb-4">
        <div class="card-header border-bottom">
          <h6 class="mb-0 fw-bold">Resumen de Cobros y Señales</h6>
        </div>
        <div class="card-body pt-3">
          <div class="d-flex justify-content-between mb-2">
            <span>Total Factura:</span>
            <strong>{{ number_format($factura->importe_total, 2) }} €</strong>
          </div>
          <div class="d-flex justify-content-between mb-2 text-success">
            <span>Total Cobrado:</span>
            <strong>{{ number_format($factura->total_pagado, 2) }} €</strong>
          </div>
          <div class="d-flex justify-content-between mb-3 text-danger border-top pt-2">
            <span>Pendiente:</span>
            <strong>{{ number_format($factura->pendiente_cobro, 2) }} €</strong>
          </div>

          <form action="{{ route('facturas.pagos.store', $factura->id) }}" method="POST" class="border rounded p-3 bg-light bg-opacity-50 mb-3">
            @csrf
            <h6 class="fw-bold mb-2">Registrar Señal / Cobro</h6>
            <div class="mb-2">
              <label class="form-label small fw-bold">Importe (€)</label>
              <input type="number" step="0.01" min="0.01" name="importe" class="form-control form-control-sm"
                value="{{ $factura->pendiente_cobro > 0 ? $factura->pendiente_cobro : '' }}" required>
            </div>
            <div class="row g-2 mb-2">
              <div class="col-6">
                <label class="form-label small fw-bold">Método</label>
                <select name="metodo" class="form-select form-select-sm" required>
                  @foreach(\App\Models\PagoFactura::METODOS as $key => $label)
                    <option value="{{ $key }}">{{ $label }}</option>
                  @endforeach
                </select>
              </div>
              <div class="col-6">
                <label class="form-label small fw-bold">Fecha</label>
                <input type="date" name="fecha_pago" class="form-control form-control-sm" value="{{ now()->toDateString() }}" required>
              </div>
            </div>
            <div class="mb-2">
              <input type="text" name="referencia" class="form-control form-control-sm" placeholder="Referencia / TPV (opcional)">
            </div>
            <div class="form-check mb-2">
              <input class="form-check-input" type="checkbox" name="es_anticipo" value="1" id="es_anticipo">
              <label class="form-check-label small" for="es_anticipo">Es una señal / anticipo</label>
            </div>
            <button type="submit" class="btn btn-sm btn-success w-100">Registrar Cobro</button>
          </form>

          <h6 class="fw-bold small text-uppercase text-muted">Movimientos de Cobro</h6>
          @forelse($factura->pagos as $pago)
            <div class="border rounded p-2 mb-2 d-flex justify-content-between align-items-center">
              <div>
                <strong class="text-success">{{ number_format($pago->importe, 2) }} €</strong>
                <span class="badge bg-label-info">{{ \App\Models\PagoFactura::METODOS[$pago->metodo] ?? $pago->metodo }}</span>
                @if($pago->es_anticipo)
                  <span class="badge bg-label-warning">Señal</span>
                @endif
                <br><small class="text-muted">{{ $pago->fecha_pago->format('d/m/Y') }} {{ $pago->referencia ? '· ' . $pago->referencia : '' }}</small>
              </div>
              <form action="{{ route('facturas.pagos.destroy', $pago->id) }}" method="POST" onsubmit="return confirm('¿Anular este cobro?')">
                @csrf @method('DELETE')
                <button type="submit" class="btn btn-sm btn-danger" title="Eliminar cobro">
                  <i class="ri-delete-bin-line me-1"></i> Quitar
                </button>
              </form>
            </div>
          @empty
            <p class="text-muted small mb-0">Sin cobros registrados todavía.</p>
          @endforelse
        </div>
      </div>
    </div>
  </div>
@endsection

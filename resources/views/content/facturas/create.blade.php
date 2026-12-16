@extends('layouts/contentNavbarLayout')

@section('title', 'Generar Factura')

@section('content')
<div class="card">
  <div class="card-header border-bottom">
    <h5 class="mb-0">Nueva Factura Detallada</h5>
  </div>
  <div class="card-body pt-4">
    @if($errors->any())
      <div class="alert alert-danger">
        <ul class="mb-0">
          @foreach($errors->all() as $error)
            <li>{{ $error }}</li>
          @endforeach
        </ul>
      </div>
    @endif

    <form action="{{ route('facturas.store') }}" method="POST">
      @csrf
      <div class="row g-3 mb-4">
        <div class="col-md-6">
          <label class="form-label fw-bold">Encargo Asociado *</label>
          <select name="encargo_id" class="form-select" required>
            <option value="">Selecciona el trabajo...</option>
            @foreach($encargos as $e)
              <option value="{{ $e->id }}">
                #{{ $e->id }} - {{ $e->vehiculo->cliente->nombre_mostrado }} ({{ $e->vehiculo->marca }} {{ $e->vehiculo->modelo }})
              </option>
            @endforeach
          </select>
        </div>

        <div class="col-md-2">
          <label class="form-label fw-bold">Tipo</label>
          <select name="tipo" class="form-select">
            <option value="ordinaria">Ordinaria</option>
            <option value="proforma">Proforma</option>
            <option value="rectificativa">Rectificativa</option>
          </select>
        </div>

        <div class="col-md-2">
          <label class="form-label fw-bold">Fecha Emisión</label>
          <input type="date" name="fecha_emision" class="form-control" value="{{ now()->toDateString() }}">
        </div>

        <div class="col-md-2">
          <label class="form-label fw-bold">Vencimiento</label>
          <input type="date" name="fecha_vencimiento" class="form-control" value="{{ now()->addDays(30)->toDateString() }}">
        </div>
      </div>

      @include('content.economico._lineas_builder', [
        'lineas' => collect(),
        'materiales' => $materiales,
        'ivaDefecto' => $ivaDefecto,
      ])

      <div class="row g-3">
        <div class="col-md-12">
          <label class="form-label fw-bold">Notas / Observaciones</label>
          <textarea name="notas" rows="2" class="form-control" placeholder="Opcional..."></textarea>
        </div>
        <div class="col-md-4">
          <div class="form-check form-switch mt-2">
            <input name="pagado" class="form-check-input" type="checkbox" id="pagado">
            <label class="form-check-label fw-bold" for="pagado">Cobrada íntegramente al emitir</label>
          </div>
        </div>
        <div class="col-md-4">
          <label class="form-label fw-bold">Fecha de Cobro (si aplica)</label>
          <input type="date" name="fecha_pago" class="form-control" value="{{ now()->toDateString() }}">
        </div>
      </div>

      <div class="mt-4 d-flex gap-2">
        <button type="submit" class="btn btn-primary">Emitir Factura</button>
        <a href="{{ route('facturas.index') }}" class="btn btn-outline-secondary">Cancelar</a>
      </div>
    </form>
  </div>
</div>
@endsection

@extends('layouts/contentNavbarLayout')

@section('title', 'Editar Presupuesto ' . $presupuesto->codigo_mostrado)

@section('content')
<div class="card">
  <div class="card-header border-bottom d-flex justify-content-between align-items-center">
    <h5 class="mb-0">Editar Presupuesto {{ $presupuesto->codigo_mostrado }}</h5>
    <small class="text-muted">Orden de Trabajo: #{{ $presupuesto->encargo_id }}</small>
  </div>
  <div class="card-body pt-4">
    <form action="{{ route('presupuestos.update', $presupuesto->id) }}" method="POST">
      @csrf @method('PUT')

      <div class="alert alert-outline-primary mb-4">
        <strong>{{ $presupuesto->encargo->vehiculo->marca }} {{ $presupuesto->encargo->vehiculo->modelo }} ({{ $presupuesto->encargo->vehiculo->matricula }})</strong><br>
        <small>Cliente: {{ $presupuesto->encargo->vehiculo->cliente->nombre_mostrado }}</small>
      </div>

      <div class="row g-3 mb-4">
        <div class="col-md-4">
          <label class="form-label fw-bold">Válido Hasta</label>
          <input type="date" name="valido_hasta" class="form-control" value="{{ $presupuesto->valido_hasta?->format('Y-m-d') }}">
        </div>
      </div>

      @include('content.economico._lineas_builder', [
        'lineas' => $presupuesto->lineas,
        'materiales' => $materiales,
        'ivaDefecto' => $ivaDefecto,
      ])

      <div class="row g-3">
        <div class="col-md-12">
          <label class="form-label fw-bold">Notas</label>
          <textarea name="notas" rows="2" class="form-control">{{ $presupuesto->notas }}</textarea>
        </div>
        <div class="col-md-12">
          <div class="form-check form-switch mt-2">
            <input name="aceptado" class="form-check-input" type="checkbox" id="aceptadoSwitch" {{ $presupuesto->aceptado ? 'checked' : '' }}>
            <label class="form-check-label fw-bold" for="aceptadoSwitch">Presupuesto Aceptado por el Cliente</label>
          </div>
        </div>
      </div>

      <div class="mt-4 d-flex justify-content-end gap-2">
        <a href="{{ route('presupuestos.index') }}" class="btn btn-outline-secondary">Cancelar</a>
        <button type="submit" class="btn btn-primary">Actualizar Cambios</button>
      </div>
    </form>
  </div>
</div>
@endsection

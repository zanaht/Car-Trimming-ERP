@extends('layouts/contentNavbarLayout')

@section('title', 'Crear Presupuesto')

@section('content')
<div class="card">
  <div class="card-header border-bottom">
    <h5 class="mb-0">Crear Presupuesto Detallado</h5>
  </div>
  <div class="card-body pt-4">
    <form action="{{ route('presupuestos.store') }}" method="POST">
      @csrf
      <div class="row g-3 mb-4">
        <div class="col-md-8">
          <label class="form-label fw-bold">Orden de Trabajo (Encargo)</label>
          <select name="encargo_id" class="form-select" required>
            @foreach($encargos as $e)
              <option value="{{ $e->id }}" @selected($encargoSeleccionado && $encargoSeleccionado->id === $e->id)>
                #{{ $e->id }} - {{ $e->vehiculo->marca }} {{ $e->vehiculo->modelo }} ({{ $e->vehiculo->cliente->nombre_mostrado }})
              </option>
            @endforeach
          </select>
        </div>
        <div class="col-md-4">
          <label class="form-label fw-bold">Válido Hasta</label>
          <input type="date" name="valido_hasta" class="form-control" value="{{ now()->addDays(30)->toDateString() }}">
        </div>
      </div>

      @include('content.economico._lineas_builder', [
        'lineas' => collect(),
        'materiales' => $materiales,
        'ivaDefecto' => $ivaDefecto,
      ])

      <div class="row g-3">
        <div class="col-md-12">
          <label class="form-label fw-bold">Notas / Condiciones del Presupuesto</label>
          <textarea name="notas" rows="2" class="form-control" placeholder="Ej: Se requiere señal del 40% para pedir el material..."></textarea>
        </div>
        <div class="col-md-12">
          <div class="form-check form-switch mt-2">
            <input name="aceptado" class="form-check-input" type="checkbox" id="aceptado">
            <label class="form-check-label fw-bold" for="aceptado">¿El cliente ha aceptado el presupuesto?</label>
          </div>
        </div>
      </div>

      <div class="mt-4 d-flex gap-2">
        <button type="submit" class="btn btn-primary">Guardar Presupuesto</button>
        <a href="{{ route('presupuestos.index') }}" class="btn btn-outline-secondary">Cancelar</a>
      </div>
    </form>
  </div>
</div>
@endsection

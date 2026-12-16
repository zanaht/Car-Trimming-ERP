@extends('layouts/contentNavbarLayout')

@section('title', 'Abrir Orden de Trabajo / Encargo — Zana CRM')

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
  <div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
      <h5 class="mb-0 fw-bold"><i class="ri-add-circle-line text-primary me-2"></i> Abrir Nueva Orden de Trabajo / Encargo</h5>
      <a href="{{ route('encargos.index') }}" class="btn btn-sm btn-outline-secondary">
        <i class="ri-arrow-left-line me-1"></i> Volver a la Lista
      </a>
    </div>
    
    <div class="card-body">
      <form action="{{ route('encargos.store') }}" method="POST" enctype="multipart/form-data">
        @csrf

        <div class="mb-3">
          <label class="form-label fw-bold">Bien / Equipo / Proyecto Asociado</label>
          <select name="vehiculo_id" class="form-select" required>
            <option value="">-- Selecciona el bien o cliente --</option>
            @foreach($vehiculos as $v)
            @php
              $selected = ($vehiculoSeleccionado == $v->id || ($clienteId && $v->cliente_id == $clienteId)) ? 'selected' : '';
            @endphp
            <option value="{{ $v->id }}" {{ $selected }}>
              {{ $v->marca }} {{ $v->modelo }} (Ref/Mat: {{ $v->matricula }}) — Cliente: {{ $v->cliente->nombre }} {{ $v->cliente->apellido }}
            </option>
            @endforeach
          </select>
          <div class="form-text">Si el cliente aún no tiene un bien o equipo registrado, puedes agregarlo primero desde el menú de Clientes/Bienes.</div>
        </div>

        <div class="mb-3">
          <label class="form-label fw-bold">Descripción del Trabajo / Proyecto</label>
          <textarea name="descripcion" class="form-control" rows="4" placeholder="Describe los requerimientos, servicios a prestar o especificaciones del trabajo..." required></textarea>
        </div>

        <div class="row">
          <div class="col-md-6 mb-3">
            <label class="form-label fw-bold">Fecha de Entrada / Apertura</label>
            <input type="date" name="fecha_entrada" class="form-control" value="{{ date('Y-m-d') }}">
          </div>

          <div class="col-md-6 mb-3">
            <label class="form-label fw-bold">Estado Inicial</label>
            <select name="estado" class="form-select">
              <option value="Pendiente">Pendiente de Inicio</option>
              <option value="En Proceso">En Proceso / Taller</option>
              <option value="Esperando Piezas">Esperando Insumos / Materiales</option>
            </select>
          </div>
        </div>

        <div class="mb-4">
          <label class="form-label fw-bold">Documentación / Imágenes de Referencia (Opcional)</label>
          <input class="form-control" type="file" name="fotos[]" multiple accept="image/*">
          <div class="form-text">Adjunta fotografías o archivos del estado inicial del encargo.</div>
        </div>

        <div class="d-flex gap-2">
          <button type="submit" class="btn btn-primary px-4">
            <i class="ri-check-line me-1"></i> Guardar y Registrar Encargo
          </button>
          <a href="{{ route('encargos.index') }}" class="btn btn-outline-secondary">Cancelar</a>
        </div>
      </form>
    </div>
  </div>
</div>
@endsection
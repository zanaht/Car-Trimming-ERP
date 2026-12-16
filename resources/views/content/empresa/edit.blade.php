@extends('layouts/contentNavbarLayout')

@section('title', 'Configuración de Mi Taller')

@section('content')
  <div class="row">
    <div class="col-12">
      <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2 border-bottom">
          <div>
            <h5 class="mb-0">Configuración de Mi Taller</h5>
            <small class="text-muted">Datos fiscales, moneda y serie de facturación de <strong>{{ $empresa->nombre }}</strong></small>
          </div>
          <span class="badge bg-label-primary">
            Plan: {{ strtoupper($empresa->plan) }} ({{ strtoupper($empresa->estado_suscripcion) }})
          </span>
        </div>

        <div class="card-body pt-4">
          <div class="alert alert-primary d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
            <div>
              <strong>Escaparate Público de tu Taller:</strong>
              <code class="ms-1">{{ route('portal.show', $empresa->slug) }}</code>
            </div>
            <a href="{{ route('portal.show', $empresa->slug) }}" target="_blank" class="btn btn-sm btn-primary">
              <i class="ri-external-link-line me-1"></i> Abrir Web Pública
            </a>
          </div>

          @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
          @endif

          @if ($errors->any())
            <div class="alert alert-danger">
              <ul class="mb-0">
                @foreach ($errors->all() as $error)
                  <li>{{ $error }}</li>
                @endforeach
              </ul>
            </div>
          @endif

          <form action="{{ route('empresa.update') }}" method="POST">
            @csrf
            @method('PUT')

            <h6 class="fw-bold text-primary mb-3">Datos Generales y Fiscales</h6>
            <div class="row g-3 mb-4">
              <div class="col-md-6">
                <label class="form-label fw-bold">Nombre Comercial del Taller</label>
                <input type="text" name="nombre" class="form-control" value="{{ old('nombre', $empresa->nombre) }}" required>
              </div>
              <div class="col-md-3">
                <label class="form-label fw-bold">NIF / CIF</label>
                <input type="text" name="nif" class="form-control" value="{{ old('nif', $empresa->nif) }}" placeholder="B12345678">
              </div>
              <div class="col-md-3">
                <label class="form-label fw-bold">Teléfono</label>
                <input type="text" name="telefono" class="form-control" value="{{ old('telefono', $empresa->telefono) }}">
              </div>
              <div class="col-md-6">
                <label class="form-label fw-bold">Email del Taller</label>
                <input type="email" name="email" class="form-control" value="{{ old('email', $empresa->email) }}">
              </div>
              <div class="col-md-6">
                <label class="form-label fw-bold">Dirección Fiscal</label>
                <input type="text" name="direccion" class="form-control" value="{{ old('direccion', $empresa->direccion) }}">
              </div>
              <div class="col-md-4">
                <label class="form-label fw-bold">Ciudad</label>
                <input type="text" name="ciudad" class="form-control" value="{{ old('ciudad', $empresa->ciudad) }}">
              </div>
              <div class="col-md-2">
                <label class="form-label fw-bold">Código Postal</label>
                <input type="text" name="codigo_postal" class="form-control" value="{{ old('codigo_postal', $empresa->codigo_postal) }}">
              </div>
            </div>

            <hr class="my-4">
            <h6 class="fw-bold text-primary mb-3">Facturación e Impuestos</h6>
            <div class="row g-3 mb-4">
              <div class="col-md-3">
                <label class="form-label fw-bold">Moneda</label>
                <select name="moneda" class="form-select" required>
                  <option value="EUR" @selected(old('moneda', $empresa->moneda) === 'EUR')>EUR (€)</option>
                  <option value="USD" @selected(old('moneda', $empresa->moneda) === 'USD')>USD ($)</option>
                  <option value="GBP" @selected(old('moneda', $empresa->moneda) === 'GBP')>GBP (£)</option>
                </select>
              </div>
              <div class="col-md-3">
                <label class="form-label fw-bold">IVA por Defecto (%)</label>
                <input type="number" step="0.01" min="0" max="50" name="iva_defecto" class="form-control"
                  value="{{ old('iva_defecto', $empresa->iva_defecto) }}" required>
              </div>
              <div class="col-md-3">
                <label class="form-label fw-bold">Serie de Factura</label>
                <input type="text" name="serie_factura" maxlength="10" class="form-control"
                  value="{{ old('serie_factura', $empresa->serie_factura) }}" required>
              </div>
              <div class="col-md-3">
                <label class="form-label fw-bold">Siguiente Nº Factura</label>
                <input type="number" min="1" name="siguiente_numero_factura" class="form-control"
                  value="{{ old('siguiente_numero_factura', $empresa->siguiente_numero_factura) }}" required>
              </div>
            </div>

            <div class="d-flex justify-content-end">
              <button type="submit" class="btn btn-primary px-4">
                <i class="ri-save-line me-1"></i> Guardar Configuración
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
@endsection

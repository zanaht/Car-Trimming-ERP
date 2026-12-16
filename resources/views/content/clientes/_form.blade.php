@if ($errors->any())
  <div class="alert alert-danger">
    <ul class="mb-0">
      @foreach ($errors->all() as $error)
        <li>{{ $error }}</li>
      @endforeach
    </ul>
  </div>
@endif

@php
  $tipoActual = old('tipo_cliente', $cliente->tipo_cliente ?? 'particular');
@endphp

<div class="row g-3">
  <div class="col-md-4">
    <label for="tipo_cliente" class="form-label fw-bold">Tipo de Cliente</label>
    <select name="tipo_cliente" id="tipo_cliente" class="form-select">
      @foreach(\App\Models\Cliente::TIPOS as $key => $label)
        <option value="{{ $key }}" @selected($tipoActual === $key)>{{ $label }}</option>
      @endforeach
    </select>
  </div>

  <div class="col-md-4">
    <label for="origen" class="form-label fw-bold">Canal de Captación</label>
    <select name="origen" id="origen" class="form-select">
      <option value="">Sin especificar</option>
      @foreach(\App\Models\SolicitudPresupuesto::CANALES as $key => $label)
        <option value="{{ $key }}" @selected(old('origen', $cliente->origen ?? '') === $key)>{{ $label }}</option>
      @endforeach
    </select>
  </div>

  <div class="col-md-4">
    <label for="nif_cif" class="form-label fw-bold">NIF / CIF</label>
    <input type="text" id="nif_cif" name="nif_cif" class="form-control" placeholder="12345678A o B12345678"
      value="{{ old('nif_cif', $cliente->nif_cif ?? '') }}">
  </div>

  <div class="col-md-6" id="grupo-razon-social">
    <label for="razon_social" class="form-label fw-bold">Razón Social / Concesionario</label>
    <input type="text" id="razon_social" name="razon_social" class="form-control" placeholder="Autos Girona S.L."
      value="{{ old('razon_social', $cliente->razon_social ?? '') }}">
  </div>

  <div class="col-md-3">
    <label for="cliente-nombre" class="form-label fw-bold">Nombre (Contacto)</label>
    <input type="text" id="cliente-nombre" name="nombre" class="form-control" placeholder="Juan"
      value="{{ old('nombre', $cliente->nombre ?? '') }}" required>
  </div>

  <div class="col-md-3">
    <label for="cliente-apellido" class="form-label fw-bold">Apellido(s)</label>
    <input type="text" id="cliente-apellido" name="apellido" class="form-control" placeholder="Pérez"
      value="{{ old('apellido', $cliente->apellido ?? '') }}">
  </div>

  <div class="col-md-6">
    <label for="cliente-telefono" class="form-label fw-bold">Teléfono</label>
    <input type="text" id="cliente-telefono" name="telefono" class="form-control" placeholder="600000000"
      value="{{ old('telefono', $cliente->telefono ?? '') }}" required>
  </div>

  <div class="col-md-6">
    <label for="cliente-correo" class="form-label fw-bold">Correo Electrónico</label>
    <input type="email" id="cliente-correo" name="correo" class="form-control" placeholder="juan.perez@example.com"
      value="{{ old('correo', $cliente->correo ?? '') }}">
  </div>

  <div class="col-md-6">
    <label for="direccion_fiscal" class="form-label fw-bold">Dirección Fiscal</label>
    <input type="text" id="direccion_fiscal" name="direccion_fiscal" class="form-control" placeholder="Av. Cataluña 45"
      value="{{ old('direccion_fiscal', $cliente->direccion_fiscal ?? '') }}">
  </div>

  <div class="col-md-4">
    <label for="ciudad" class="form-label fw-bold">Ciudad</label>
    <input type="text" id="ciudad" name="ciudad" class="form-control" value="{{ old('ciudad', $cliente->ciudad ?? '') }}">
  </div>

  <div class="col-md-2">
    <label for="codigo_postal" class="form-label fw-bold">Código Postal</label>
    <input type="text" id="codigo_postal" name="codigo_postal" class="form-control" value="{{ old('codigo_postal', $cliente->codigo_postal ?? '') }}">
  </div>

  <div class="col-12">
    <label for="notas_crm" class="form-label fw-bold">Notas CRM (condiciones, preferencias, acuerdos con concesionario)</label>
    <textarea id="notas_crm" name="notas_crm" rows="3" class="form-control"
      placeholder="Ej: Tarifa especial concesionario, prefiere contacto por WhatsApp...">{{ old('notas_crm', $cliente->notas_crm ?? '') }}</textarea>
  </div>
</div>

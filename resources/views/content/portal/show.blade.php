@extends('layouts/blankLayout')

@section('title', $empresa->nombre . ' - Tapicería del Automóvil')

@section('content')
@php
  $cleanPhone = $empresa->telefono ? preg_replace('/[^0-9]/', '', $empresa->telefono) : null;
@endphp

<nav class="navbar navbar-expand-lg bg-white border-bottom sticky-top py-3">
  <div class="container">
    <span class="navbar-brand fw-bold fs-4 text-primary">
      <i class="ri-car-line me-1"></i> {{ $empresa->nombre }}
    </span>
    <div class="d-flex align-items-center gap-2">
      @if($cleanPhone)
        <a href="https://wa.me/{{ $cleanPhone }}" target="_blank" class="btn btn-success btn-sm">
          <i class="ri-whatsapp-line me-1"></i> WhatsApp
        </a>
      @endif
      <a href="#pedir-presupuesto" class="btn btn-primary btn-sm">
        <i class="ri-file-list-3-line me-1"></i> Pedir Presupuesto
      </a>
    </div>
  </div>
</nav>

<section class="py-5 bg-light border-bottom">
  <div class="container text-center">
    <span class="badge bg-label-primary mb-2">TALLER ESPECIALIZADO EN TAPICERÍA</span>
    <h1 class="display-5 fw-bold mb-3">{{ $empresa->nombre }}</h1>
    <p class="lead text-muted mx-auto mb-4" style="max-width: 680px;">
      Restauración de techos, volantes, asientos en piel o alcántara, paneles y tapicería integral.
      @if($empresa->ciudad)
        Atención personalizada en <strong>{{ $empresa->ciudad }}</strong>.
      @endif
    </p>
    <div class="d-flex justify-content-center flex-wrap gap-3">
      <a href="#pedir-presupuesto" class="btn btn-primary btn-lg">
        <i class="ri-send-plane-line me-1"></i> Solicitar Presupuesto Sin Compromiso
      </a>
      <a href="#galeria-trabajos" class="btn btn-outline-primary btn-lg">
        <i class="ri-image-line me-1"></i> Ver Trabajos Realizados
      </a>
    </div>
  </div>
</section>

<!-- Galería de Trabajos -->
<section id="galeria-trabajos" class="py-5">
  <div class="container">
    <div class="text-center mb-4">
      <h2 class="fw-bold">Nuestros Trabajos de Tapicería</h2>
      <p class="text-muted">Resultados reales realizados en nuestro taller.</p>
    </div>

    @if($fotos->isNotEmpty())
      <div class="row g-4">
        @foreach($fotos as $foto)
          <div class="col-md-6 col-lg-4">
            <div class="card h-100 shadow-sm">
              @if($foto->tipo === 'antes' && $foto->despues)
                <div class="row g-0">
                  <div class="col-6 position-relative">
                    <img src="{{ asset('storage/' . $foto->ruta) }}" class="img-fluid w-100" style="height: 210px; object-fit: cover;" alt="Antes">
                    <span class="badge bg-warning position-absolute top-0 start-0 m-2">ANTES</span>
                  </div>
                  <div class="col-6 position-relative">
                    <img src="{{ asset('storage/' . $foto->despues->ruta) }}" class="img-fluid w-100" style="height: 210px; object-fit: cover;" alt="Después">
                    <span class="badge bg-success position-absolute top-0 end-0 m-2">DESPUÉS</span>
                  </div>
                </div>
              @else
                <img src="{{ asset('storage/' . $foto->ruta) }}" class="card-img-top" style="height: 210px; object-fit: cover;" alt="{{ $foto->titulo_galeria }}">
              @endif
              <div class="card-body">
                @if($foto->categoria_texto)
                  <span class="badge bg-label-{{ $foto->categoria_badge ?? 'primary' }} mb-2">{{ $foto->categoria_texto }}</span>
                @endif
                <h5 class="card-title fw-bold mb-1">{{ $foto->titulo_galeria ?: 'Trabajo de Tapicería' }}</h5>
                <p class="card-text text-muted small mb-0">{{ $foto->descripcion }}</p>
              </div>
            </div>
          </div>
        @endforeach
      </div>
    @else
      <div class="text-center py-4 text-muted border rounded">
        Este taller aún está preparando su galería de trabajos. ¡Pídenos presupuesto directo abajo!
      </div>
    @endif
  </div>
</section>

<!-- Formulario de Presupuesto -->
<section id="pedir-presupuesto" class="py-5 bg-light border-top">
  <div class="container" style="max-width: 760px;">
    <div class="card shadow-sm">
      <div class="card-header border-bottom">
        <h4 class="mb-0 fw-bold">Solicitar Presupuesto en {{ $empresa->nombre }}</h4>
      </div>
      <div class="card-body pt-4">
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

        <form action="{{ route('portal.solicitar', $empresa->slug) }}" method="POST">
          @csrf
          {{-- Campo honeypot invisible para frenar bots --}}
          <div style="display:none;" aria-hidden="true">
            <input type="text" name="website" tabindex="-1" autocomplete="off">
          </div>

          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label fw-bold">Tu Nombre *</label>
              <input type="text" name="nombre_contacto" class="form-control" value="{{ old('nombre_contacto') }}" required>
            </div>
            <div class="col-md-6">
              <label class="form-label fw-bold">Teléfono / WhatsApp *</label>
              <input type="text" name="telefono" class="form-control" value="{{ old('telefono') }}" required>
            </div>
            <div class="col-md-6">
              <label class="form-label fw-bold">Correo Electrónico</label>
              <input type="email" name="correo" class="form-control" value="{{ old('correo') }}">
            </div>
            <div class="col-md-6">
              <label class="form-label fw-bold">Vehículo / Pieza *</label>
              <input type="text" name="vehiculo_texto" class="form-control" placeholder="Ej: Audi A4 2015 / Volante" value="{{ old('vehiculo_texto') }}" required>
            </div>
            <div class="col-md-12">
              <label class="form-label fw-bold">Servicio que necesitas *</label>
              <select name="servicio_solicitado" class="form-select" required>
                @foreach(\App\Models\SolicitudPresupuesto::SERVICIOS as $key => $label)
                  <option value="{{ $key }}" @selected(old('servicio_solicitado') === $key)>{{ $label }}</option>
                @endforeach
              </select>
            </div>
            <div class="col-12">
              <label class="form-label fw-bold">Cuéntanos qué quieres tapizar o reparar *</label>
              <textarea name="descripcion" rows="4" class="form-control" placeholder="Color deseado, estado actual del techo/asientos/volante..." required>{{ old('descripcion') }}</textarea>
            </div>
            <div class="col-12">
              <button type="submit" class="btn btn-primary btn-lg w-100">
                <i class="ri-send-plane-line me-1"></i> Enviar Solicitud de Presupuesto
              </button>
            </div>
          </div>
        </form>
      </div>
    </div>
  </div>
</section>

<footer class="py-4 text-center text-muted small border-top bg-white">
  <div class="container">
    <strong>{{ $empresa->nombre }}</strong>
    @if($empresa->direccion) · {{ $empresa->direccion }} {{ $empresa->ciudad }} @endif
    @if($empresa->telefono) · Tel: {{ $empresa->telefono }} @endif
  </div>
</footer>
@endsection

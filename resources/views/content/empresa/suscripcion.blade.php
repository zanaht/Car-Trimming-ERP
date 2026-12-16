@extends('layouts/contentNavbarLayout')

@section('title', 'Mi Plan y Suscripción')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
  <div>
    <h4 class="fw-bold mb-1">Mi Plan y Suscripción SaaS</h4>
    <p class="text-muted small mb-0">Estado de la cuenta de <strong>{{ $empresa->nombre }}</strong> y límites de trabajadores.</p>
  </div>
</div>

@if(session('error'))
  <div class="alert alert-danger">{{ session('error') }}</div>
@endif

<div class="card mb-4">
  <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-3">
    <div>
      <span class="badge bg-label-primary mb-2">PLAN ACTUAL</span>
      <h4 class="fw-bold mb-1">{{ $planActual['nombre'] ?? $empresa->plan }}</h4>
      <p class="text-muted mb-0">
        Estado:
        <strong class="text-{{ $empresa->suscripcionVigente() ? 'success' : 'danger' }}">
          {{ strtoupper($empresa->estado_suscripcion) }}
          @if($empresa->trialExpirado()) (PRUEBA CADUCADA) @endif
        </strong>
        @if($empresa->trial_ends_at && $empresa->estado_suscripcion === 'trial')
          · Válida hasta el <strong>{{ $empresa->trial_ends_at->format('d/m/Y') }}</strong>
        @endif
      </p>
    </div>

    <div class="text-end">
      <div class="small text-muted text-uppercase fw-bold">Trabajadores en tu taller</div>
      <h3 class="mb-0 fw-bold">
        {{ $usuariosActuales }} / {{ $maxUsuarios !== null ? $maxUsuarios : 'Ilimitados' }}
      </h3>
      <a href="{{ route('usuarios.index') }}" class="btn btn-sm btn-primary mt-2">Gestionar Trabajadores</a>
    </div>
  </div>
</div>

<div class="row g-3">
  @foreach($plans as $key => $plan)
    @php $esActual = $empresa->plan === $key; @endphp
    <div class="col-md-3">
      <div class="card h-100 {{ $esActual ? 'border border-primary shadow-sm' : '' }}">
        <div class="card-body d-flex flex-column justify-content-between">
          <div>
            <div class="d-flex justify-content-between align-items-center mb-2">
              <h6 class="fw-bold mb-0">{{ $plan['nombre'] }}</h6>
              @if($esActual)
                <span class="badge bg-primary">Actual</span>
              @endif
            </div>
            <h3 class="fw-bold text-primary mb-2">{{ $plan['precio_mensual'] }} € <small class="fs-6 text-muted">/ mes</small></h3>
            <p class="text-muted small">{{ $plan['descripcion'] }}</p>
            <ul class="list-unstyled small mb-3">
              <li class="mb-1"><i class="ri-check-line text-success me-1"></i>
                {{ $plan['max_usuarios'] ? 'Hasta ' . $plan['max_usuarios'] . ' trabajadores' : 'Trabajadores ilimitados' }}
              </li>
              <li class="mb-1"><i class="ri-check-line text-success me-1"></i> CRM Leads + Concesionarios</li>
              <li class="mb-1"><i class="ri-check-line text-success me-1"></i> Presupuestos, Facturas y Stock</li>
            </ul>
          </div>
          <div>
            @if($esActual)
              <button type="button" class="btn btn-outline-primary w-100" disabled>Plan Contratado</button>
            @else
              <button type="button" class="btn btn-primary w-100" disabled title="Disponible al conectar Stripe">
                Cambiar a {{ $plan['nombre'] }}
              </button>
            @endif
          </div>
        </div>
      </div>
    </div>
  @endforeach
</div>
@endsection

@extends('layouts/contentNavbarLayout')

@section('title', 'SuperAdmin SaaS - Talleres')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
  <div>
    <h4 class="fw-bold mb-1">Panel SuperAdmin · Control de Talleres SaaS</h4>
    <p class="text-muted small mb-0">Gestiona planes, pruebas gratuitas, activaciones y suspensiones de toda tu plataforma.</p>
  </div>
</div>

@if(session('success'))
  <div class="alert alert-success">{{ session('success') }}</div>
@endif
@if(session('error'))
  <div class="alert alert-danger">{{ session('error') }}</div>
@endif

<!-- KPIs Globales -->
<div class="row g-3 mb-4">
  <div class="col-6 col-md-2">
    <div class="card h-100">
      <div class="card-body">
        <small class="text-muted text-uppercase fw-bold">Total Talleres</small>
        <h4 class="mb-0 fw-bold text-primary">{{ $kpis['total_talleres'] }}</h4>
      </div>
    </div>
  </div>
  <div class="col-6 col-md-2">
    <div class="card h-100">
      <div class="card-body">
        <small class="text-muted text-uppercase fw-bold">De Pago Activos</small>
        <h4 class="mb-0 fw-bold text-success">{{ $kpis['activos'] }}</h4>
      </div>
    </div>
  </div>
  <div class="col-6 col-md-2">
    <div class="card h-100">
      <div class="card-body">
        <small class="text-muted text-uppercase fw-bold">En Prueba</small>
        <h4 class="mb-0 fw-bold text-info">{{ $kpis['en_prueba'] }}</h4>
      </div>
    </div>
  </div>
  <div class="col-6 col-md-2">
    <div class="card h-100">
      <div class="card-body">
        <small class="text-muted text-uppercase fw-bold">Suspendidos</small>
        <h4 class="mb-0 fw-bold text-danger">{{ $kpis['suspendidos'] }}</h4>
      </div>
    </div>
  </div>
  <div class="col-6 col-md-2">
    <div class="card h-100">
      <div class="card-body">
        <small class="text-muted text-uppercase fw-bold">Usuarios Totales</small>
        <h4 class="mb-0 fw-bold">{{ $kpis['total_usuarios'] }}</h4>
      </div>
    </div>
  </div>
  <div class="col-6 col-md-2">
    <div class="card h-100">
      <div class="card-body">
        <small class="text-muted text-uppercase fw-bold">MRR Estimado</small>
        <h4 class="mb-0 fw-bold text-success">{{ number_format($kpis['mrr'], 0) }} €</h4>
      </div>
    </div>
  </div>
</div>

<div class="card">
  <div class="card-header border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
    <div class="d-flex flex-wrap gap-1">
      <a href="{{ route('superadmin.talleres.index', ['search' => $search]) }}" class="btn btn-sm {{ !$estado ? 'btn-primary' : 'btn-outline-primary' }}">Todos</a>
      <a href="{{ route('superadmin.talleres.index', ['estado' => 'active', 'search' => $search]) }}" class="btn btn-sm {{ $estado === 'active' ? 'btn-success' : 'btn-outline-success' }}">Activos</a>
      <a href="{{ route('superadmin.talleres.index', ['estado' => 'trial', 'search' => $search]) }}" class="btn btn-sm {{ $estado === 'trial' ? 'btn-info' : 'btn-outline-info' }}">Prueba</a>
      <a href="{{ route('superadmin.talleres.index', ['estado' => 'pending', 'search' => $search]) }}" class="btn btn-sm {{ $estado === 'pending' ? 'btn-warning text-white' : 'btn-outline-warning' }}">Pendientes</a>
      <a href="{{ route('superadmin.talleres.index', ['estado' => 'suspended', 'search' => $search]) }}" class="btn btn-sm {{ $estado === 'suspended' ? 'btn-danger' : 'btn-outline-danger' }}">Suspendidos</a>
    </div>

    <form method="GET" action="{{ route('superadmin.talleres.index') }}" class="d-flex gap-2">
      @if($estado)
        <input type="hidden" name="estado" value="{{ $estado }}">
      @endif
      <input type="text" name="search" class="form-control form-control-sm" placeholder="Buscar taller, email, NIF..." value="{{ $search }}">
      <button type="submit" class="btn btn-sm btn-primary">Buscar</button>
    </form>
  </div>

  <div class="table-responsive text-nowrap">
    <table class="table table-hover align-middle">
      <thead class="table-light">
        <tr>
          <th>Taller</th>
          <th>Plan</th>
          <th>Suscripción</th>
          <th>Fin Prueba</th>
          <th class="text-center">Uso (Usu / Cli / OT)</th>
          <th class="text-center">Acciones</th>
        </tr>
      </thead>
      <tbody>
        @foreach($talleres as $taller)
          <tr>
            <td>
              <strong>{{ $taller->nombre }}</strong>
              <br><small class="text-muted">{{ $taller->email ?: 'Sin email' }}</small>
            </td>
            <td>
              <form action="{{ route('superadmin.talleres.update', $taller->id) }}" method="POST" class="d-flex align-items-center gap-1">
                @csrf @method('PUT')
                <input type="hidden" name="activo" value="{{ $taller->activo ? 1 : 0 }}">
                <select name="plan" class="form-select form-select-sm" style="width: 145px;">
                  @foreach($plans as $key => $p)
                    <option value="{{ $key }}" @selected($taller->plan === $key)>{{ $p['nombre'] }}</option>
                  @endforeach
                </select>
                <select name="estado_suscripcion" class="form-select form-select-sm" style="width: 115px;">
                  <option value="trial" @selected($taller->estado_suscripcion === 'trial')>Prueba</option>
                  <option value="active" @selected($taller->estado_suscripcion === 'active')>Activa</option>
                  <option value="pending" @selected($taller->estado_suscripcion === 'pending')>Pendiente</option>
                  <option value="past_due" @selected($taller->estado_suscripcion === 'past_due')>Impago</option>
                  <option value="suspended" @selected($taller->estado_suscripcion === 'suspended')>Suspendida</option>
                </select>
                <button type="submit" class="btn btn-sm btn-primary">Guardar</button>
              </form>
            </td>
            <td>
              <span class="badge bg-{{ $taller->activo ? 'success' : 'danger' }}">
                {{ $taller->activo ? 'ACTIVO' : 'DESACTIVADO' }}
              </span>
            </td>
            <td>
              @if($taller->trial_ends_at)
                <span class="badge bg-label-{{ $taller->trial_ends_at->isPast() ? 'danger' : 'info' }}">
                  {{ $taller->trial_ends_at->format('d/m/Y') }}
                </span>
              @else
                <span class="text-muted small">—</span>
              @endif
            </td>
            <td class="text-center">
              <span class="badge bg-label-primary">{{ $taller->users_count }} usu</span>
              <span class="badge bg-label-secondary">{{ $taller->clientes_count }} cli</span>
              <span class="badge bg-label-info">{{ $taller->encargos_count }} OT</span>
            </td>
            <td class="text-center">
              <div class="d-flex justify-content-center gap-2">
                <form action="{{ route('superadmin.talleres.extender', $taller->id) }}" method="POST">
                  @csrf
                  <button type="submit" class="btn btn-sm btn-info text-white">+14d Prueba</button>
                </form>
                <form action="{{ route('superadmin.talleres.toggle', $taller->id) }}" method="POST">
                  @csrf @method('PATCH')
                  <button type="submit" class="btn btn-sm btn-{{ $taller->activo ? 'danger' : 'success' }}">
                    {{ $taller->activo ? 'Suspender' : 'Activar' }}
                  </button>
                </form>
              </div>
            </td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>

  @if($talleres->hasPages())
    <div class="card-footer d-flex justify-content-center">
      {{ $talleres->appends(['estado' => $estado, 'search' => $search])->links() }}
    </div>
  @endif
</div>
@endsection

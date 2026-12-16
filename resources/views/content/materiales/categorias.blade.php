@extends('layouts/contentNavbarLayout')

@section('title', 'Inventario y Control de Materiales — Zana CRM')

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
  <!-- Header -->
  <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
      <h4 class="fw-bold mb-1"><i class="ri-box-3-line text-primary me-2"></i> Inventario Inteligente de Materiales</h4>
      <p class="text-muted small mb-0">Control de insumos, valoración de almacén y alertas automáticas de bajo stock</p>
    </div>
    @if(Auth::user()->role === 'admin')
    <a href="{{ route('materiales.create') }}" class="btn btn-primary">
      <i class="ri-add-line me-1"></i> Registrar Material
    </a>
    @endif
  </div>

  <!-- Métricas Rápidas de Inventario -->
  <div class="row g-3 mb-4">
    <div class="col-md-4">
      <div class="card card-border-shadow-primary h-100">
        <div class="card-body d-flex justify-content-between align-items-center">
          <div>
            <span class="d-block text-muted small fw-bold text-uppercase">Total Artículos Registrados</span>
            <h4 class="mb-0 fw-bold text-primary">{{ $totalMateriales }}</h4>
          </div>
          <div class="avatar bg-label-primary p-2 rounded">
            <i class="ri-archive-line fs-3"></i>
          </div>
        </div>
      </div>
    </div>

    <div class="col-md-4">
      <div class="card card-border-shadow-success h-100">
        <div class="card-body d-flex justify-content-between align-items-center">
          <div>
            <span class="d-block text-muted small fw-bold text-uppercase">Valor Estimado Almacén</span>
            <h4 class="mb-0 fw-bold text-success">€ {{ number_format($valorInventario, 2) }}</h4>
          </div>
          <div class="avatar bg-label-success p-2 rounded">
            <i class="ri-money-euro-circle-line fs-3"></i>
          </div>
        </div>
      </div>
    </div>

    <div class="col-md-4">
      <div class="card card-border-shadow-danger h-100">
        <div class="card-body d-flex justify-content-between align-items-center">
          <div>
            <span class="d-block text-muted small fw-bold text-uppercase">Alertas Stock Bajo</span>
            <h4 class="mb-0 fw-bold text-danger">{{ $materialesBajoStock->count() }}</h4>
            <small class="text-muted">Requieren reposición</small>
          </div>
          <div class="avatar bg-label-danger p-2 rounded">
            <i class="ri-alarm-warning-line fs-3"></i>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Banner Alertas de Stock Bajo -->
  @if($materialesBajoStock->count() > 0)
  <div class="card alert-inventory mb-4 border-start border-danger border-4">
    <div class="card-body py-3">
      <div class="d-flex align-items-center mb-2">
        <i class="ri-error-warning-fill text-danger fs-4 me-2"></i>
        <h6 class="fw-bold text-danger mb-0">¡Atención! Insumos por debajo del stock mínimo recomendado</h6>
      </div>
      <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
          <thead>
            <tr>
              <th>Material</th>
              <th>Categoría</th>
              <th class="text-center">Stock Actual</th>
              <th class="text-center">Stock Mínimo</th>
              <th class="text-end">Acción</th>
            </tr>
          </thead>
          <tbody>
            @foreach($materialesBajoStock as $mb)
            <tr>
              <td><strong class="text-dark">{{ $mb->nombre }}</strong></td>
              <td><span class="badge bg-label-secondary">{{ $mb->tipo }}</span></td>
              <td class="text-center">
                <span class="badge bg-danger px-3">{{ (float)$mb->stock }} {{ $mb->unidad }}</span>
              </td>
              <td class="text-center"><span class="text-muted">{{ (float)$mb->stock_minimo }} {{ $mb->unidad }}</span></td>
              <td class="text-end">
                <a href="{{ route('materiales.edit', $mb->id) }}" class="btn btn-xs btn-outline-danger">
                  <i class="ri-pencil-line me-1"></i> Reponer / Editar
                </a>
              </td>
            </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </div>
  </div>
  @endif

  <!-- Rejilla de Categorías -->
  <h5 class="fw-bold mb-3">Categorías de Almacén</h5>
  <div class="row g-3">
    @php
        $misCategorias = [
            'Tejidos y pieles',
            'Espumas y rellenos',
            'Hilos y sistemas de costura',
            'Elementos metálicos y fijaciones',
            'Adhesivos y selladores',
            'Preparación de superficies'
        ];

        $conteos = $categorias->pluck('total', 'tipo')->toArray();
    @endphp

    @foreach($misCategorias as $catName)
        <div class="col-md-4 col-lg-4">
            <a href="{{ route('materiales.index', ['tipo' => $catName]) }}" class="text-decoration-none">
                <div class="card h-100 shadow-sm border text-center hover-shadow">
                    <div class="card-body py-4">
                        <div class="avatar bg-label-primary p-3 rounded-circle mx-auto mb-3">
                          <i class="ri-folder-open-line fs-3"></i>
                        </div>
                        <h6 class="fw-bold text-dark mb-1">{{ $catName }}</h6>
                        <span class="badge bg-label-primary px-3 py-1 rounded-pill">
                          {{ $conteos[$catName] ?? 0 }} producto(s)
                        </span>
                    </div>
                </div>
            </a>
        </div>
    @endforeach
  </div>
</div>

<style>
    .hover-shadow { transition: all 0.2s ease-in-out; border-radius: 12px; }
    .hover-shadow:hover { 
        border-color: var(--bs-primary) !important; 
        transform: translateY(-4px);
        box-shadow: 0 10px 20px rgba(115,103,240,0.12) !important;
    }
</style>
@endsection

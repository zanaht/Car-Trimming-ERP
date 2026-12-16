@extends('layouts/contentNavbarLayout')

@section('title', 'Proveedor - ' . $proveedor->nombre)

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
  <div>
    <h4 class="fw-bold mb-1">{{ $proveedor->nombre }}</h4>
    <p class="text-muted small mb-0">{{ $proveedor->categoria_principal ?: 'Proveedor General' }} {{ $proveedor->nif_cif ? '· NIF/CIF: ' . $proveedor->nif_cif : '' }}</p>
  </div>
  <div class="d-flex gap-2">
    @can('create', \App\Models\Compra::class)
      <a href="{{ route('compras.create', ['proveedor_id' => $proveedor->id]) }}" class="btn btn-success">
        <i class="ri-shopping-cart-2-line me-1"></i> Nuevo Pedido
      </a>
    @endcan
    @can('update', $proveedor)
      <a href="{{ route('proveedores.edit', $proveedor->id) }}" class="btn btn-warning text-white">
        <i class="ri-pencil-line me-1"></i> Editar
      </a>
    @endcan
    <a href="{{ route('proveedores.index') }}" class="btn btn-outline-secondary">Volver</a>
  </div>
</div>

@if(session('success'))
  <div class="alert alert-success">{{ session('success') }}</div>
@endif

<div class="row g-4">
  <div class="col-lg-4">
    <div class="card">
      <div class="card-header border-bottom"><h6 class="mb-0 fw-bold">Datos de Contacto</h6></div>
      <div class="card-body pt-3">
        <p class="mb-2"><strong>Contacto:</strong> {{ $proveedor->persona_contacto ?: '—' }}</p>
        <p class="mb-2"><strong>Teléfono:</strong> {{ $proveedor->telefono ?: '—' }}</p>
        <p class="mb-2"><strong>Email:</strong> {{ $proveedor->email ?: '—' }}</p>
        <p class="mb-2"><strong>Dirección:</strong> {{ $proveedor->direccion ?: '—' }}</p>
        @if($proveedor->notas)
          <p class="mb-0"><strong>Notas:</strong><br>{{ $proveedor->notas }}</p>
        @endif
      </div>
    </div>
  </div>

  <div class="col-lg-8">
    <div class="card mb-4">
      <div class="card-header border-bottom"><h6 class="mb-0 fw-bold">Historial de Pedidos ({{ $proveedor->compras->count() }})</h6></div>
      <div class="table-responsive">
        <table class="table table-hover align-middle">
          <thead class="table-light">
            <tr>
              <th>Código</th>
              <th>Fecha</th>
              <th class="text-end">Total</th>
              <th class="text-center">Estado</th>
              <th class="text-center">Acción</th>
            </tr>
          </thead>
          <tbody>
            @forelse($proveedor->compras as $compra)
              @php
                $info = \App\Models\Compra::ESTADOS[$compra->estado] ?? ['label' => $compra->estado, 'color' => 'secondary'];
              @endphp
              <tr>
                <td><strong class="text-primary">{{ $compra->codigo_mostrado }}</strong></td>
                <td>{{ $compra->fecha_pedido->format('d/m/Y') }}</td>
                <td class="text-end fw-bold">{{ number_format($compra->total, 2) }} €</td>
                <td class="text-center"><span class="badge bg-label-{{ $info['color'] }}">{{ $info['label'] }}</span></td>
                <td class="text-center">
                  <a href="{{ route('compras.show', $compra->id) }}" class="btn btn-sm btn-primary">Ver Pedido</a>
                </td>
              </tr>
            @empty
              <tr><td colspan="5" class="text-center py-3 text-muted">Sin pedidos registrados.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
@endsection

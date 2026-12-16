@extends('layouts/contentNavbarLayout')

@section('title', 'Compras a Proveedores')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
  <div>
    <h4 class="fw-bold mb-1">Pedidos y Compras a Proveedores</h4>
    <p class="text-muted small mb-0">Al marcar una compra como recibida, el stock de tus materiales se incrementa automáticamente.</p>
  </div>
  <div class="d-flex gap-2">
    <a href="{{ route('almacen.movimientos') }}" class="btn btn-outline-primary">
      <i class="ri-exchange-box-line me-1"></i> Movimientos Stock
    </a>
    @can('create', \App\Models\Compra::class)
      <a href="{{ route('compras.create') }}" class="btn btn-primary">
        <i class="ri-add-line me-1"></i> Nueva Compra
      </a>
    @endcan
  </div>
</div>

@if(session('success'))
  <div class="alert alert-success">{{ session('success') }}</div>
@endif
@if(session('error'))
  <div class="alert alert-danger">{{ session('error') }}</div>
@endif

<div class="card">
  <div class="card-header border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
    <div class="d-flex flex-wrap gap-1">
      <a href="{{ route('compras.index', ['search' => $search]) }}" class="btn btn-sm {{ !$estado ? 'btn-primary' : 'btn-outline-primary' }}">Todas</a>
      @foreach(\App\Models\Compra::ESTADOS as $key => $info)
        <a href="{{ route('compras.index', ['estado' => $key, 'search' => $search]) }}"
          class="btn btn-sm {{ $estado === $key ? 'btn-' . $info['color'] : 'btn-outline-secondary' }}">
          {{ $info['label'] }}
        </a>
      @endforeach
    </div>

    <form method="GET" action="{{ route('compras.index') }}" class="d-flex gap-2">
      @if($estado)
        <input type="hidden" name="estado" value="{{ $estado }}">
      @endif
      <input type="text" name="search" class="form-control form-control-sm" placeholder="Buscar código o proveedor..." value="{{ $search }}">
      <button type="submit" class="btn btn-sm btn-primary">Buscar</button>
    </form>
  </div>

  <div class="table-responsive text-nowrap">
    <table class="table table-hover align-middle">
      <thead class="table-light">
        <tr>
          <th>Código</th>
          <th>Proveedor</th>
          <th>Fecha Pedido</th>
          <th>Recepción</th>
          <th class="text-end">Total</th>
          <th class="text-center">Estado</th>
          <th class="text-center">Acciones</th>
        </tr>
      </thead>
      <tbody>
        @forelse($compras as $c)
          @php
            $info = \App\Models\Compra::ESTADOS[$c->estado] ?? ['label' => $c->estado, 'color' => 'secondary'];
          @endphp
          <tr>
            <td><strong class="text-primary">{{ $c->codigo_mostrado }}</strong></td>
            <td class="fw-bold">{{ $c->proveedor?->nombre ?? '—' }}</td>
            <td>{{ $c->fecha_pedido->format('d/m/Y') }}</td>
            <td>{{ $c->fecha_recepcion ? $c->fecha_recepcion->format('d/m/Y') : 'Pendiente' }}</td>
            <td class="text-end fw-bold">{{ number_format($c->total, 2) }} €</td>
            <td class="text-center"><span class="badge bg-label-{{ $info['color'] }}">{{ $info['label'] }}</span></td>
            <td class="text-center">
              <div class="d-flex justify-content-center gap-2">
                <a href="{{ route('compras.show', $c->id) }}" class="btn btn-sm btn-primary">
                  <i class="ri-eye-line me-1"></i> Ver
                </a>
                @if($c->estado !== 'recibido')
                  @can('update', $c)
                    <form action="{{ route('compras.recibir', $c->id) }}" method="POST" onsubmit="return confirm('¿Confirmar recepción de mercancía y sumar al stock?')">
                      @csrf
                      <button type="submit" class="btn btn-sm btn-success">
                        <i class="ri-check-double-line me-1"></i> Recibir Stock
                      </button>
                    </form>
                  @endcan
                  @can('delete', $c)
                    <form action="{{ route('compras.destroy', $c->id) }}" method="POST" onsubmit="return confirm('¿Eliminar este pedido de compra?')">
                      @csrf @method('DELETE')
                      <button type="submit" class="btn btn-sm btn-danger">
                        <i class="ri-delete-bin-line me-1"></i> Eliminar
                      </button>
                    </form>
                  @endcan
                @endif
              </div>
            </td>
          </tr>
        @empty
          <tr>
            <td colspan="7" class="text-center py-4 text-muted">No hay pedidos de compra registrados.</td>
          </tr>
        @endforelse
      </tbody>
    </table>
  </div>

  @if($compras->hasPages())
    <div class="card-footer d-flex justify-content-center">
      {{ $compras->appends(['estado' => $estado, 'search' => $search])->links() }}
    </div>
  @endif
</div>
@endsection

@extends('layouts/contentNavbarLayout')

@section('title', 'Compra ' . $compra->codigo_mostrado)

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
  <div>
    <h4 class="fw-bold mb-1">Pedido {{ $compra->codigo_mostrado }}</h4>
    <p class="text-muted small mb-0">
      Proveedor: <strong>{{ $compra->proveedor?->nombre }}</strong> · Fecha: {{ $compra->fecha_pedido->format('d/m/Y') }}
    </p>
  </div>
  <div class="d-flex gap-2">
    @if($compra->estado !== 'recibido')
      @can('update', $compra)
        <form action="{{ route('compras.recibir', $compra->id) }}" method="POST" onsubmit="return confirm('¿Confirmar recepción de mercancía y sumar al stock?')">
          @csrf
          <button type="submit" class="btn btn-success">
            <i class="ri-check-double-line me-1"></i> Marcar Recibido y Sumar Stock
          </button>
        </form>
      @endcan
      @can('delete', $compra)
        <form action="{{ route('compras.destroy', $compra->id) }}" method="POST" onsubmit="return confirm('¿Eliminar este pedido de compra?')">
          @csrf @method('DELETE')
          <button type="submit" class="btn btn-danger">
            <i class="ri-delete-bin-line me-1"></i> Eliminar
          </button>
        </form>
      @endcan
    @endif
    <a href="{{ route('compras.index') }}" class="btn btn-outline-secondary">Volver</a>
  </div>
</div>

@if(session('success'))
  <div class="alert alert-success">{{ session('success') }}</div>
@endif
@if(session('error'))
  <div class="alert alert-danger">{{ session('error') }}</div>
@endif

<div class="row g-4">
  <div class="col-lg-8">
    <div class="card">
      <div class="card-header border-bottom d-flex justify-content-between align-items-center">
        <h6 class="mb-0 fw-bold">Líneas del Pedido</h6>
        @php
          $info = \App\Models\Compra::ESTADOS[$compra->estado] ?? ['label' => $compra->estado, 'color' => 'secondary'];
        @endphp
        <span class="badge bg-label-{{ $info['color'] }}">{{ $info['label'] }}</span>
      </div>
      <div class="table-responsive">
        <table class="table align-middle">
          <thead class="table-light">
            <tr>
              <th>Material</th>
              <th class="text-end">Cantidad</th>
              <th class="text-end">Coste Unit.</th>
              <th class="text-end">IVA</th>
              <th class="text-end">Total</th>
            </tr>
          </thead>
          <tbody>
            @foreach($compra->lineas as $linea)
              <tr>
                <td>
                  <strong>{{ $linea->material?->nombre ?? 'Material' }}</strong>
                  <br><small class="text-muted">Stock actual: {{ $linea->material?->stock }} {{ $linea->material?->unidad }}</small>
                </td>
                <td class="text-end">{{ number_format($linea->cantidad, 2) }}</td>
                <td class="text-end">{{ number_format($linea->coste_unitario, 2) }} €</td>
                <td class="text-end">{{ number_format($linea->iva_porcentaje, 0) }}%</td>
                <td class="text-end fw-bold">{{ number_format($linea->total_linea, 2) }} €</td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
      <div class="card-footer text-end">
        <div>Subtotal: <strong>{{ number_format($compra->subtotal, 2) }} €</strong></div>
        <div>IVA: <strong>{{ number_format($compra->iva_total, 2) }} €</strong></div>
        <div class="fs-5 text-primary">Total Compra: <strong>{{ number_format($compra->total, 2) }} €</strong></div>
      </div>
    </div>
  </div>

  <div class="col-lg-4">
    <div class="card">
      <div class="card-header border-bottom"><h6 class="mb-0 fw-bold">Movimientos Generados</h6></div>
      <div class="card-body pt-3">
        @forelse($compra->movimientos as $mov)
          <div class="border rounded p-2 mb-2">
            <strong>{{ $mov->material?->nombre }}</strong>
            <span class="badge bg-label-success">+{{ number_format($mov->cantidad, 2) }}</span>
            <br><small class="text-muted">Stock: {{ $mov->stock_anterior }} → {{ $mov->stock_nuevo }}</small>
          </div>
        @empty
          <p class="text-muted small mb-0">Aún no se ha dado entrada en almacén.</p>
        @endforelse
      </div>
    </div>
  </div>
</div>
@endsection

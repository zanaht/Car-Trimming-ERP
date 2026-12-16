@extends('layouts/contentNavbarLayout')

@section('title', 'Movimientos de Stock')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
  <div>
    <h4 class="fw-bold mb-1">Historial de Movimientos de Stock</h4>
    <p class="text-muted small mb-0">Trazabilidad completa de entradas por compras, consumos en encargos y devoluciones.</p>
  </div>
  <div class="d-flex gap-2">
    <a href="{{ route('compras.index') }}" class="btn btn-primary">Ver Compras</a>
    <a href="{{ route('materiales.index') }}" class="btn btn-outline-secondary">Ver Materiales</a>
  </div>
</div>

<div class="card">
  <div class="card-header border-bottom d-flex gap-2 flex-wrap">
    <a href="{{ route('almacen.movimientos') }}" class="btn btn-sm {{ !$tipo ? 'btn-primary' : 'btn-outline-primary' }}">Todos</a>
    <a href="{{ route('almacen.movimientos', ['tipo' => 'entrada']) }}" class="btn btn-sm {{ $tipo === 'entrada' ? 'btn-success' : 'btn-outline-success' }}">Entradas (Compras)</a>
    <a href="{{ route('almacen.movimientos', ['tipo' => 'salida']) }}" class="btn btn-sm {{ $tipo === 'salida' ? 'btn-danger' : 'btn-outline-danger' }}">Salidas (Taller)</a>
    <a href="{{ route('almacen.movimientos', ['tipo' => 'ajuste']) }}" class="btn btn-sm {{ $tipo === 'ajuste' ? 'btn-warning text-white' : 'btn-outline-warning' }}">Ajustes / Devoluciones</a>
  </div>

  <div class="table-responsive text-nowrap">
    <table class="table table-hover align-middle">
      <thead class="table-light">
        <tr>
          <th>Fecha</th>
          <th>Material</th>
          <th class="text-center">Tipo</th>
          <th class="text-end">Cantidad</th>
          <th class="text-center">Stock Ant. → Nuevo</th>
          <th>Motivo / Origen</th>
          <th>Usuario</th>
        </tr>
      </thead>
      <tbody>
        @forelse($movimientos as $m)
          @php
            $badge = match($m->tipo) {
              'entrada' => 'success',
              'salida' => 'danger',
              default => 'warning',
            };
          @endphp
          <tr>
            <td><small>{{ $m->created_at->format('d/m/Y H:i') }}</small></td>
            <td class="fw-bold">{{ $m->material?->nombre ?? '—' }}</td>
            <td class="text-center"><span class="badge bg-label-{{ $badge }}">{{ strtoupper($m->tipo) }}</span></td>
            <td class="text-end fw-bold">
              {{ $m->tipo === 'salida' ? '-' : '+' }}{{ number_format($m->cantidad, 2) }} {{ $m->material?->unidad }}
            </td>
            <td class="text-center">{{ $m->stock_anterior }} → <strong>{{ $m->stock_nuevo }}</strong></td>
            <td>{{ $m->motivo ?: '—' }}</td>
            <td>{{ $m->usuario?->name ?? 'Sistema' }}</td>
          </tr>
        @empty
          <tr><td colspan="7" class="text-center py-4 text-muted">Sin movimientos de stock registrados aún.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>

  @if($movimientos->hasPages())
    <div class="card-footer d-flex justify-content-center">
      {{ $movimientos->appends(['tipo' => $tipo])->links() }}
    </div>
  @endif
</div>
@endsection

@extends('layouts/contentNavbarLayout')

@section('title', 'Gestión de Facturas')

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
  <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <h4 class="fw-bold mb-0">Historial Económico y Facturación</h4>
    @can('create', \App\Models\Factura::class)
    <div class="d-flex gap-2">
      <a href="{{ route('facturas.create') }}" class="btn btn-primary">
        <i class="ri-add-line me-1"></i> Generar Factura
      </a>
    </div>
    @endcan
  </div>

  @if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
  @endif

  <div class="card shadow-sm border-0">
    <div class="card-header border-bottom d-flex flex-wrap justify-content-between align-items-center gap-3 py-3">
      <div class="d-flex flex-wrap gap-1">
        <a href="{{ route('facturas.index', ['search' => request('search')]) }}"
          class="btn btn-sm {{ !request('estado') ? 'btn-primary' : 'btn-outline-primary' }}">Todas</a>
        @foreach(\App\Models\Factura::ESTADOS as $key => $info)
          @if(in_array($key, ['pendiente', 'parcial', 'pagada'], true))
            <a href="{{ route('facturas.index', ['estado' => $key, 'search' => request('search')]) }}"
              class="btn btn-sm {{ request('estado') === $key ? 'btn-' . $info['color'] : 'btn-outline-secondary' }}">
              {{ $info['label'] }}
            </a>
          @endif
        @endforeach
      </div>

      <div class="d-flex align-items-center gap-2 ms-auto flex-wrap">
        <form method="GET" action="{{ route('facturas.index') }}" class="d-flex gap-2">
          @if(request('estado'))
            <input type="hidden" name="estado" value="{{ request('estado') }}">
          @endif
          <input type="text" name="search" class="form-control form-control-sm" placeholder="Buscar código, cliente o importe..." value="{{ request('search') }}">
          <button type="submit" class="btn btn-sm btn-outline-primary">Buscar</button>
        </form>
        <button class="btn btn-sm btn-outline-success btn-export-csv" data-filename="facturas_taller">
          <i class="ri-file-excel-line me-1"></i> Exportar
        </button>
      </div>
    </div>

    <div class="table-responsive text-nowrap">
      <table class="table table-hover align-middle">
        <thead class="table-light">
          <tr>
            <th class="fw-bold">Número</th>
            <th class="fw-bold">Cliente / Vehículo</th>
            <th class="fw-bold text-end">Total</th>
            <th class="fw-bold text-end">Cobrado / Pend.</th>
            <th class="fw-bold text-center">Estado</th>
            <th class="fw-bold">Fecha Emisión</th>
            <th class="fw-bold text-center">Operaciones</th>
          </tr>
        </thead>
        <tbody>
          @forelse($facturas as $f)
          @php
            $estadoKey = $f->estado ?: ($f->pagado ? 'pagada' : 'pendiente');
            $estadoInfo = \App\Models\Factura::ESTADOS[$estadoKey] ?? ['label' => strtoupper($estadoKey), 'color' => 'secondary'];
          @endphp
          <tr>
            <td>
              <span class="text-primary fw-bold">{{ $f->codigo_mostrado }}</span>
              @if($f->tipo && $f->tipo !== 'ordinaria')
                <br><small class="text-muted">{{ strtoupper($f->tipo) }}</small>
              @endif
            </td>
            <td>
              <div class="d-flex flex-column">
                <span class="fw-bold text-dark">{{ $f->encargo->vehiculo->cliente->nombre_mostrado }}</span>
                <small class="text-muted">{{ $f->encargo->vehiculo->marca }} {{ $f->encargo->vehiculo->modelo }}</small>
              </div>
            </td>
            <td class="text-end"><span class="fw-bold text-dark fs-6">{{ number_format($f->importe_total, 2) }} €</span></td>
            <td class="text-end">
              <small class="text-success d-block">Cobrado: {{ number_format($f->total_pagado, 2) }} €</small>
              @if($f->pendiente_cobro > 0)
                <small class="text-danger">Pend.: {{ number_format($f->pendiente_cobro, 2) }} €</small>
              @endif
            </td>
            <td class="text-center">
              <span class="badge bg-{{ $estadoInfo['color'] }} text-white px-3">{{ strtoupper($estadoInfo['label']) }}</span>
            </td>
            <td>{{ ($f->fecha_emision ?? $f->created_at)->format('d/m/Y') }}</td>
            <td>
              <div class="d-flex justify-content-center gap-2">
                <a href="{{ route('facturas.imprimir', $f->id) }}" class="btn btn-sm btn-info fw-bold" target="_blank">
                  <i class="ri-printer-line me-1"></i> PDF
                </a>
                @can('update', $f)
                  @if(!$f->pagado)
                  <form action="{{ route('facturas.marcarPagado', $f->id) }}" method="POST" onsubmit="return confirm('¿Liquidar el saldo pendiente de esta factura?')">
                    @csrf @method('PATCH')
                    <button type="submit" class="btn btn-sm btn-success fw-bold">
                      <i class="ri-check-line me-1"></i> Cobrar
                    </button>
                  </form>
                  @endif
                  <a href="{{ route('facturas.edit', $f->id) }}" class="btn btn-sm btn-primary fw-bold">
                    <i class="ri-edit-line me-1"></i> Gestionar
                  </a>
                @endcan
                @can('delete', $f)
                  <form action="{{ route('facturas.destroy', $f->id) }}" method="POST" onsubmit="return confirm('¿Seguro que quieres borrar esta factura?')">
                    @csrf @method('DELETE')
                    <button type="submit" class="btn btn-sm btn-danger fw-bold" title="Eliminar factura">
                      <i class="ri-delete-bin-line me-1"></i> Eliminar
                    </button>
                  </form>
                @endcan
              </div>
            </td>
          </tr>
          @empty
          <tr>
            <td colspan="7" class="text-center py-5 text-muted">
              No se encontraron facturas registradas.
            </td>
          </tr>
          @endforelse
        </tbody>
      </table>
    </div>
    @if($facturas->hasPages())
    <div class="card-footer d-flex justify-content-center">
      {{ $facturas->appends(request()->query())->links() }}
    </div>
    @endif
  </div>
</div>
@endsection

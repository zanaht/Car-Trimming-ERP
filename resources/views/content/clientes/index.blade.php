@extends('layouts/contentNavbarLayout')

@section('content')
<style>
    .search-container { min-width: 250px; }
    .search-icon { top: 50%; transform: translateY(-50%); left: 15px; color: #a1acb8; }
    .clear-search { top: 50%; transform: translateY(-50%); right: 10px; color: #a1acb8; cursor: pointer; }
</style>

<div class="card">
  <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-3">
    <h5 class="mb-0">Gestión de Clientes (CRM)</h5>
    <div class="d-flex flex-wrap align-items-center gap-2 ms-auto">
      <div class="btn-group" role="group" aria-label="Filtrar por tipo">
        <a href="{{ route('clientes.index', ['search' => request('search')]) }}"
          class="btn btn-sm {{ !request('tipo') ? 'btn-primary' : 'btn-outline-primary' }}">Todos</a>
        <a href="{{ route('clientes.index', ['tipo' => 'particular', 'search' => request('search')]) }}"
          class="btn btn-sm {{ request('tipo') === 'particular' ? 'btn-primary' : 'btn-outline-primary' }}">Particulares</a>
        <a href="{{ route('clientes.index', ['tipo' => 'concesionario', 'search' => request('search')]) }}"
          class="btn btn-sm {{ request('tipo') === 'concesionario' ? 'btn-primary' : 'btn-outline-primary' }}">Concesionarios</a>
        <a href="{{ route('clientes.index', ['tipo' => 'flota', 'search' => request('search')]) }}"
          class="btn btn-sm {{ request('tipo') === 'flota' ? 'btn-primary' : 'btn-outline-primary' }}">Flotas</a>
      </div>
      <!-- Buscador -->
      <form method="GET" action="{{ route('clientes.index') }}" class="d-flex position-relative me-2 search-container">
        @if(request('tipo'))
          <input type="hidden" name="tipo" value="{{ request('tipo') }}">
        @endif
        <input type="text" name="search" class="form-control ps-5 pe-4 w-100" placeholder="Buscar por nombre, NIF o telf..." value="{{ request('search') }}">
        <i class="ri-search-line position-absolute search-icon"></i>
        @if(request('search'))
        <a href="{{ route('clientes.index') }}" class="position-absolute clear-search" title="Limpiar búsqueda">
          <i class="ri-close-circle-line"></i>
        </a>
        @endif
      </form>

      <button type="button" class="btn btn-outline-success" onclick="exportTableToExcel('clientes-table', 'clientes_zanacrm')">
        <i class="ri-file-excel-2-line me-1"></i> Exportar
      </button>
      <a href="{{ route('clientes.create') }}" class="btn btn-primary"><i class="ri-user-add-line me-1"></i> Nuevo Cliente</a>
    </div>
  </div>

  <div class="table-responsive text-nowrap">
    <table class="table table-hover" id="clientes-table">
      <thead>
        <tr>
          <th>Código</th>
          <th>Cliente / Empresa</th>
          <th>Tipo</th>
          <th>Teléfono</th>
          <th>Correo</th>
          <th class="text-center">Trabajos</th>
          <th class="text-end">Total Facturado</th>
          <th class="text-center">Acciones</th>
        </tr>
      </thead>
      <tbody>
        @foreach($clientes as $c)
        @php
          $encargosC = $c->vehiculos->flatMap->encargos;
          $totalFactC = $encargosC->map(fn($e) => $e->factura)->filter()->sum('importe_total');
        @endphp
        <tr>
          <td><strong class="text-primary">#{{ $c->id }}</strong></td>
          <td>
            <a href="{{ route('clientes.show', $c->id) }}" class="fw-bold text-heading text-decoration-none">
              {{ $c->nombre_mostrado }}
            </a>
            @if($c->nif_cif)
              <br><small class="text-muted">NIF/CIF: {{ $c->nif_cif }}</small>
            @endif
          </td>
          <td>
            @php
              $tipoBadge = match($c->tipo_cliente) {
                'concesionario' => 'warning',
                'flota' => 'info',
                default => 'secondary',
              };
            @endphp
            <span class="badge bg-label-{{ $tipoBadge }}">{{ \App\Models\Cliente::TIPOS[$c->tipo_cliente] ?? 'Particular' }}</span>
          </td>
          <td>{{ $c->telefono }}</td>
          <td>{{ $c->correo ?? '—' }}</td>
          <td class="text-center">
            <span class="badge bg-label-info">{{ $encargosC->count() }}</span>
          </td>
          <td class="text-end fw-bold text-success">
            € {{ number_format($totalFactC, 2) }}
          </td>
          <td>
            <div class="d-flex justify-content-center gap-2">
              <a href="{{ route('clientes.show', $c->id) }}" class="btn btn-sm btn-primary" title="Ficha 360°">
                <i class="ri-user-search-line me-1"></i> Ficha 360°
              </a>
              <a href="{{ route('clientes.edit', $c->id) }}" class="btn btn-sm btn-warning text-white" title="Editar cliente">
                <i class="ri-pencil-line me-1"></i> Editar
              </a>

              <form action="{{ route('clientes.destroy', $c->id) }}" method="POST" onsubmit="return confirm('¿Eliminar cliente del sistema?')">
                @csrf @method('DELETE')
                <button type="submit" class="btn btn-sm btn-danger" title="Eliminar cliente">
                  <i class="ri-delete-bin-line me-1"></i> Eliminar
                </button>
              </form>
            </div>
          </td>
        </tr>
        @endforeach
      </tbody>
    </table>
  </div>
  @if($clientes->hasPages())
  <div class="card-footer d-flex justify-content-center">
    {{ $clientes->appends(['search' => request('search'), 'tipo' => request('tipo')])->links() }}
  </div>
  @endif
</div>

<script>
function exportTableToExcel(tableID, filename = ''){
    let downloadLink;
    const dataType = 'application/vnd.ms-excel';
    const tableSelect = document.getElementById(tableID);
    const tableClone = tableSelect.cloneNode(true);
    const rows = tableClone.querySelectorAll('tr');
    rows.forEach(row => { if(row.lastElementChild) row.removeChild(row.lastElementChild); });
    const tableHTML = tableClone.outerHTML.replace(/ /g, '%20');
    filename = filename ? filename + '.xls' : 'clientes_zanacrm.xls';
    downloadLink = document.createElement("a");
    document.body.appendChild(downloadLink);
    if(navigator.msSaveOrOpenBlob){
        const blob = new Blob(['\ufeff', tableHTML], { type: dataType });
        navigator.msSaveOrOpenBlob(blob, filename);
    } else {
        downloadLink.href = 'data:' + dataType + ', ' + tableHTML;
        downloadLink.download = filename;
        downloadLink.click();
    }
}
</script>
@endsection
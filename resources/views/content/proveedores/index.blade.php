@extends('layouts/contentNavbarLayout')

@section('title', 'Proveedores del Taller')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
  <div>
    <h4 class="fw-bold mb-1">Proveedores de Materiales</h4>
    <p class="text-muted small mb-0">Distribuidores de telas, pieles, alcántara, espumas, hilos y adhesivos.</p>
  </div>
  @can('create', \App\Models\Proveedor::class)
    <a href="{{ route('proveedores.create') }}" class="btn btn-primary">
      <i class="ri-add-line me-1"></i> Nuevo Proveedor
    </a>
  @endcan
</div>

@if(session('success'))
  <div class="alert alert-success">{{ session('success') }}</div>
@endif

<div class="card">
  <div class="card-header border-bottom d-flex justify-content-between align-items-center flex-wrap gap-2">
    <h6 class="mb-0 fw-bold">Directorio de Proveedores</h6>
    <form method="GET" action="{{ route('proveedores.index') }}" class="d-flex gap-2">
      <input type="text" name="search" class="form-control form-control-sm" placeholder="Buscar nombre, NIF, categoría..." value="{{ $search }}">
      <button type="submit" class="btn btn-sm btn-primary">Buscar</button>
    </form>
  </div>

  <div class="table-responsive text-nowrap">
    <table class="table table-hover align-middle">
      <thead class="table-light">
        <tr>
          <th>Proveedor</th>
          <th>Categoría</th>
          <th>Contacto</th>
          <th class="text-center">Materiales</th>
          <th class="text-center">Pedidos</th>
          <th class="text-center">Acciones</th>
        </tr>
      </thead>
      <tbody>
        @forelse($proveedores as $prov)
          <tr>
            <td>
              <a href="{{ route('proveedores.show', $prov->id) }}" class="fw-bold text-heading text-decoration-none">
                {{ $prov->nombre }}
              </a>
              @if($prov->nif_cif)
                <br><small class="text-muted">NIF/CIF: {{ $prov->nif_cif }}</small>
              @endif
            </td>
            <td><span class="badge bg-label-info">{{ $prov->categoria_principal ?: 'General' }}</span></td>
            <td>
              <span>{{ $prov->persona_contacto ?: '—' }}</span>
              @if($prov->telefono)
                <br><small class="text-muted">{{ $prov->telefono }}</small>
              @endif
            </td>
            <td class="text-center"><span class="badge bg-label-primary">{{ $prov->materiales_count }}</span></td>
            <td class="text-center"><span class="badge bg-label-secondary">{{ $prov->compras_count }}</span></td>
            <td class="text-center">
              <div class="d-flex justify-content-center gap-2">
                <a href="{{ route('proveedores.show', $prov->id) }}" class="btn btn-sm btn-primary">
                  <i class="ri-eye-line me-1"></i> Ver
                </a>
                @can('update', $prov)
                  <a href="{{ route('proveedores.edit', $prov->id) }}" class="btn btn-sm btn-warning text-white">
                    <i class="ri-pencil-line me-1"></i> Editar
                  </a>
                @endcan
                @can('delete', $prov)
                  <form action="{{ route('proveedores.destroy', $prov->id) }}" method="POST" onsubmit="return confirm('¿Eliminar proveedor?')">
                    @csrf @method('DELETE')
                    <button type="submit" class="btn btn-sm btn-danger">
                      <i class="ri-delete-bin-line me-1"></i> Eliminar
                    </button>
                  </form>
                @endcan
              </div>
            </td>
          </tr>
        @empty
          <tr>
            <td colspan="6" class="text-center py-4 text-muted">No hay proveedores registrados todavía.</td>
          </tr>
        @endforelse
      </tbody>
    </table>
  </div>

  @if($proveedores->hasPages())
    <div class="card-footer d-flex justify-content-center">
      {{ $proveedores->appends(['search' => $search])->links() }}
    </div>
  @endif
</div>
@endsection

@extends('layouts/contentNavbarLayout')

@section('title', 'Editar Proveedor')

@section('content')
<div class="card">
  <div class="card-header border-bottom">
    <h5 class="mb-0">Editar Proveedor: {{ $proveedor->nombre }}</h5>
  </div>
  <div class="card-body pt-4">
    <form action="{{ route('proveedores.update', $proveedor->id) }}" method="POST">
      @csrf @method('PUT')
      @include('content.proveedores._form', ['proveedor' => $proveedor])
      <div class="mt-4 d-flex gap-2">
        <button type="submit" class="btn btn-primary">Actualizar Proveedor</button>
        <a href="{{ route('proveedores.show', $proveedor->id) }}" class="btn btn-outline-secondary">Cancelar</a>
      </div>
    </form>
  </div>
</div>
@endsection

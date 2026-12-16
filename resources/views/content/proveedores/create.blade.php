@extends('layouts/contentNavbarLayout')

@section('title', 'Nuevo Proveedor')

@section('content')
<div class="card">
  <div class="card-header border-bottom">
    <h5 class="mb-0">Registrar Proveedor</h5>
  </div>
  <div class="card-body pt-4">
    <form action="{{ route('proveedores.store') }}" method="POST">
      @csrf
      @include('content.proveedores._form', ['proveedor' => null])
      <div class="mt-4 d-flex gap-2">
        <button type="submit" class="btn btn-primary">Guardar Proveedor</button>
        <a href="{{ route('proveedores.index') }}" class="btn btn-outline-secondary">Cancelar</a>
      </div>
    </form>
  </div>
</div>
@endsection

@extends('layouts/contentNavbarLayout')

@section('title', 'Nuevo Cliente')

@section('content')
<div class="card">
  <div class="card-header border-bottom">
    <h5 class="mb-0">Registrar Cliente (Particular o Concesionario)</h5>
  </div>
  <div class="card-body pt-4">
    <form action="{{ route('clientes.store') }}" method="POST">
      @csrf
      @include('content.clientes._form', ['cliente' => null])

      <div class="mt-4 d-flex gap-2">
        <button type="submit" class="btn btn-primary">Guardar Cliente</button>
        <a href="{{ route('clientes.index') }}" class="btn btn-outline-secondary">Cancelar</a>
      </div>
    </form>
  </div>
</div>
@endsection

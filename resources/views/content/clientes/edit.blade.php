@extends('layouts/contentNavbarLayout')

@section('title', 'Editar Cliente')

@section('content')
<div class="card">
  <div class="card-header border-bottom">
    <h5 class="mb-0">Editar Cliente: {{ $cliente->nombre_mostrado }}</h5>
  </div>
  <div class="card-body pt-4">
    <form action="{{ route('clientes.update', $cliente->id) }}" method="POST">
      @csrf @method('PUT')
      @include('content.clientes._form', ['cliente' => $cliente])

      <div class="mt-4 d-flex gap-2">
        <button type="submit" class="btn btn-primary">Actualizar Cliente</button>
        <a href="{{ route('clientes.show', $cliente->id) }}" class="btn btn-outline-secondary">Cancelar</a>
      </div>
    </form>
  </div>
</div>
@endsection

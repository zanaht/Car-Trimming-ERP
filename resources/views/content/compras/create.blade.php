@extends('layouts/contentNavbarLayout')

@section('title', 'Nueva Compra a Proveedor')

@section('content')
<div class="card">
  <div class="card-header border-bottom">
    <h5 class="mb-0">Nuevo Pedido de Compra a Proveedor</h5>
  </div>
  <div class="card-body pt-4">
    @if($errors->any())
      <div class="alert alert-danger">
        <ul class="mb-0">
          @foreach($errors->all() as $error)
            <li>{{ $error }}</li>
          @endforeach
        </ul>
      </div>
    @endif

    <form action="{{ route('compras.store') }}" method="POST">
      @csrf
      <div class="row g-3 mb-4">
        <div class="col-md-6">
          <label class="form-label fw-bold">Proveedor *</label>
          <select name="proveedor_id" class="form-select" required>
            <option value="">Selecciona un proveedor...</option>
            @foreach($proveedores as $prov)
              <option value="{{ $prov->id }}" @selected((int) old('proveedor_id', $proveedorSeleccionado) === (int) $prov->id)>
                {{ $prov->nombre }} {{ $prov->categoria_principal ? "({$prov->categoria_principal})" : '' }}
              </option>
            @endforeach
          </select>
        </div>
        <div class="col-md-3">
          <label class="form-label fw-bold">Fecha Pedido *</label>
          <input type="date" name="fecha_pedido" class="form-control" value="{{ old('fecha_pedido', now()->toDateString()) }}" required>
        </div>
        <div class="col-md-3 d-flex align-items-end">
          <div class="form-check form-switch mb-2">
            <input class="form-check-input" type="checkbox" name="recibir_ahora" value="1" id="recibir_ahora">
            <label class="form-check-label fw-bold" for="recibir_ahora">Recibir y sumar stock ya</label>
          </div>
        </div>
      </div>

      <div class="border rounded p-3 mb-4 bg-light bg-opacity-50">
        <div class="d-flex justify-content-between align-items-center mb-3">
          <h6 class="mb-0 fw-bold">Materiales del Pedido</h6>
          <button type="button" class="btn btn-sm btn-primary" id="btn-add-linea-compra">
            <i class="ri-add-line me-1"></i> Añadir Material
          </button>
        </div>

        <div class="table-responsive">
          <table class="table table-sm align-middle bg-white">
            <thead class="table-light">
              <tr>
                <th style="width: 40%">Material *</th>
                <th style="width: 15%">Cantidad *</th>
                <th style="width: 18%">Coste Unit. (€) *</th>
                <th style="width: 12%">IVA %</th>
                <th style="width: 10%" class="text-end">Total</th>
                <th style="width: 5%"></th>
              </tr>
            </thead>
            <tbody id="tbody-compra">
              <tr class="compra-row">
                <td>
                  <select name="lineas[0][material_id]" class="form-select form-select-sm compra-material" required>
                    <option value="">Selecciona material...</option>
                    @foreach($materiales as $mat)
                      <option value="{{ $mat->id }}" data-coste="{{ $mat->precio_coste ?? $mat->precio_unitario }}">
                        {{ $mat->nombre }} (Stock: {{ $mat->stock }} {{ $mat->unidad }})
                      </option>
                    @endforeach
                  </select>
                </td>
                <td><input type="number" step="0.01" min="0.01" name="lineas[0][cantidad]" class="form-control form-control-sm compra-cantidad" value="1" required></td>
                <td><input type="number" step="0.01" min="0" name="lineas[0][coste_unitario]" class="form-control form-control-sm compra-coste" value="0" required></td>
                <td><input type="number" step="0.01" min="0" max="50" name="lineas[0][iva_porcentaje]" class="form-control form-control-sm compra-iva" value="{{ $ivaDefecto }}"></td>
                <td class="text-end fw-bold compra-total">0.00 €</td>
                <td class="text-center">
                  <button type="button" class="btn btn-sm btn-danger btn-remove-compra" title="Quitar fila">
                    <i class="ri-delete-bin-line"></i>
                  </button>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <div class="mb-3">
        <label class="form-label fw-bold">Notas del Pedido</label>
        <textarea name="notas" rows="2" class="form-control">{{ old('notas') }}</textarea>
      </div>

      <div class="d-flex gap-2">
        <button type="submit" class="btn btn-primary">Guardar Pedido</button>
        <a href="{{ route('compras.index') }}" class="btn btn-outline-secondary">Cancelar</a>
      </div>
    </form>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
  const tbody = document.getElementById('tbody-compra');
  const btnAdd = document.getElementById('btn-add-linea-compra');
  const ivaDefecto = {{ json_encode($ivaDefecto) }};

  function recalcularCompra() {
    tbody.querySelectorAll('.compra-row').forEach(row => {
      const cant = parseFloat(row.querySelector('.compra-cantidad')?.value || 0);
      const coste = parseFloat(row.querySelector('.compra-coste')?.value || 0);
      const iva = parseFloat(row.querySelector('.compra-iva')?.value || 0);
      const total = cant * coste * (1 + (iva / 100));
      row.querySelector('.compra-total').textContent = total.toFixed(2) + ' €';
    });
  }

  function reindexCompra() {
    tbody.querySelectorAll('.compra-row').forEach((row, index) => {
      row.querySelectorAll('input, select').forEach(el => {
        if (el.name) el.name = el.name.replace(/lineas\[\d+\]/, `lineas[${index}]`);
      });
    });
  }

  tbody.addEventListener('input', recalcularCompra);
  tbody.addEventListener('change', function (e) {
    if (e.target.classList.contains('compra-material')) {
      const opt = e.target.selectedOptions[0];
      const row = e.target.closest('.compra-row');
      if (opt && opt.value) {
        row.querySelector('.compra-coste').value = opt.dataset.coste || 0;
      }
      recalcularCompra();
    }
  });

  tbody.addEventListener('click', function (e) {
    const btn = e.target.closest('.btn-remove-compra');
    if (btn && tbody.querySelectorAll('.compra-row').length > 1) {
      btn.closest('.compra-row').remove();
      reindexCompra();
      recalcularCompra();
    }
  });

  btnAdd.addEventListener('click', function () {
    const clone = tbody.querySelector('.compra-row').cloneNode(true);
    clone.querySelector('.compra-material').value = '';
    clone.querySelector('.compra-cantidad').value = '1';
    clone.querySelector('.compra-coste').value = '0';
    clone.querySelector('.compra-iva').value = ivaDefecto;
    tbody.appendChild(clone);
    reindexCompra();
    recalcularCompra();
  });

  recalcularCompra();
});
</script>
@endsection

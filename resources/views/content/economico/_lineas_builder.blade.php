@php
  $lineasExistentes = $lineas ?? collect();
@endphp

<div class="border rounded p-3 mb-4 bg-light bg-opacity-50">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <div>
      <h6 class="mb-0 fw-bold">Partidas / Desglose del Documento</h6>
      <small class="text-muted">Añade materiales, mano de obra o servicios de tapicería (con IVA por defecto del {{ $ivaDefecto }}%).</small>
    </div>
    <button type="button" class="btn btn-sm btn-primary" id="btn-add-linea">
      <i class="ri-add-line me-1"></i> Añadir Partida
    </button>
  </div>

  <div class="table-responsive">
    <table class="table table-sm align-middle bg-white" id="tabla-lineas-economicas">
      <thead class="table-light">
        <tr>
          <th style="width: 14%">Tipo</th>
          <th style="width: 18%">Material (opc.)</th>
          <th style="width: 26%">Concepto</th>
          <th style="width: 9%">Cant.</th>
          <th style="width: 11%">Precio Base</th>
          <th style="width: 8%">Dto %</th>
          <th style="width: 8%">IVA %</th>
          <th style="width: 10%" class="text-end">Total</th>
          <th style="width: 4%"></th>
        </tr>
      </thead>
      <tbody id="tbody-lineas">
        @forelse($lineasExistentes as $idx => $linea)
          <tr class="linea-row">
            <td>
              <select name="lineas[{{ $idx }}][tipo]" class="form-select form-select-sm linea-tipo">
                <option value="servicio" @selected($linea->tipo === 'servicio')>Servicio</option>
                <option value="material" @selected($linea->tipo === 'material')>Material</option>
                <option value="mano_obra" @selected($linea->tipo === 'mano_obra')>Mano de Obra</option>
              </select>
            </td>
            <td>
              <select name="lineas[{{ $idx }}][material_id]" class="form-select form-select-sm linea-material">
                <option value="">— Libre —</option>
                @foreach($materiales as $mat)
                  <option value="{{ $mat->id }}" data-precio="{{ $mat->precio_unitario }}" data-nombre="{{ $mat->nombre }}" @selected((int) $linea->material_id === (int) $mat->id)>
                    {{ $mat->nombre }}
                  </option>
                @endforeach
              </select>
            </td>
            <td><input type="text" name="lineas[{{ $idx }}][concepto]" class="form-control form-control-sm linea-concepto" value="{{ $linea->concepto }}" required></td>
            <td><input type="number" step="0.01" min="0" name="lineas[{{ $idx }}][cantidad]" class="form-control form-control-sm linea-cantidad" value="{{ $linea->cantidad }}"></td>
            <td><input type="number" step="0.01" min="0" name="lineas[{{ $idx }}][precio_unitario]" class="form-control form-control-sm linea-precio" value="{{ $linea->precio_unitario }}"></td>
            <td><input type="number" step="0.01" min="0" max="100" name="lineas[{{ $idx }}][descuento]" class="form-control form-control-sm linea-descuento" value="{{ $linea->descuento }}"></td>
            <td><input type="number" step="0.01" min="0" max="50" name="lineas[{{ $idx }}][iva_porcentaje]" class="form-control form-control-sm linea-iva" value="{{ $linea->iva_porcentaje }}"></td>
            <td class="text-end fw-bold linea-total">{{ number_format($linea->total_linea, 2) }} €</td>
            <td class="text-center"><button type="button" class="btn btn-sm btn-danger btn-remove-linea" title="Quitar partida"><i class="ri-delete-bin-line"></i></button></td>
          </tr>
        @empty
          <tr class="linea-row">
            <td>
              <select name="lineas[0][tipo]" class="form-select form-select-sm linea-tipo">
                <option value="servicio">Servicio</option>
                <option value="material">Material</option>
                <option value="mano_obra">Mano de Obra</option>
              </select>
            </td>
            <td>
              <select name="lineas[0][material_id]" class="form-select form-select-sm linea-material">
                <option value="">— Libre —</option>
                @foreach($materiales as $mat)
                  <option value="{{ $mat->id }}" data-precio="{{ $mat->precio_unitario }}" data-nombre="{{ $mat->nombre }}">{{ $mat->nombre }}</option>
                @endforeach
              </select>
            </td>
            <td><input type="text" name="lineas[0][concepto]" class="form-control form-control-sm linea-concepto" placeholder="Ej: Tapizado de techo en Alcántara"></td>
            <td><input type="number" step="0.01" min="0" name="lineas[0][cantidad]" class="form-control form-control-sm linea-cantidad" value="1"></td>
            <td><input type="number" step="0.01" min="0" name="lineas[0][precio_unitario]" class="form-control form-control-sm linea-precio" value="0"></td>
            <td><input type="number" step="0.01" min="0" max="100" name="lineas[0][descuento]" class="form-control form-control-sm linea-descuento" value="0"></td>
            <td><input type="number" step="0.01" min="0" max="50" name="lineas[0][iva_porcentaje]" class="form-control form-control-sm linea-iva" value="{{ $ivaDefecto }}"></td>
            <td class="text-end fw-bold linea-total">0.00 €</td>
            <td class="text-center"><button type="button" class="btn btn-sm btn-danger btn-remove-linea" title="Quitar partida"><i class="ri-delete-bin-line"></i></button></td>
          </tr>
        @endforelse
      </tbody>
    </table>
  </div>

  <div class="d-flex justify-content-end mt-3">
    <div class="text-end">
      <div>Base Imponible: <strong id="resumen-subtotal">0.00 €</strong></div>
      <div>IVA: <strong id="resumen-iva">0.00 €</strong></div>
      <div class="fs-5 text-primary">Total: <strong id="resumen-total">0.00 €</strong></div>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
  const tbody = document.getElementById('tbody-lineas');
  const btnAdd = document.getElementById('btn-add-linea');
  const ivaDefecto = {{ json_encode($ivaDefecto) }};

  function recalcular() {
    let subtotal = 0;
    let ivaTotal = 0;

    tbody.querySelectorAll('.linea-row').forEach(row => {
      const cant = parseFloat(row.querySelector('.linea-cantidad')?.value || 0);
      const precio = parseFloat(row.querySelector('.linea-precio')?.value || 0);
      const dto = parseFloat(row.querySelector('.linea-descuento')?.value || 0);
      const iva = parseFloat(row.querySelector('.linea-iva')?.value || 0);

      const base = cant * precio * (1 - (dto / 100));
      const ivaLinea = base * (iva / 100);
      const total = base + ivaLinea;

      subtotal += base;
      ivaTotal += ivaLinea;

      const totalCell = row.querySelector('.linea-total');
      if (totalCell) totalCell.textContent = total.toFixed(2) + ' €';
    });

    document.getElementById('resumen-subtotal').textContent = subtotal.toFixed(2) + ' €';
    document.getElementById('resumen-iva').textContent = ivaTotal.toFixed(2) + ' €';
    document.getElementById('resumen-total').textContent = (subtotal + ivaTotal).toFixed(2) + ' €';
  }

  function reindexRows() {
    tbody.querySelectorAll('.linea-row').forEach((row, index) => {
      row.querySelectorAll('input, select').forEach(el => {
        if (el.name) {
          el.name = el.name.replace(/lineas\[\d+\]/, `lineas[${index}]`);
        }
      });
    });
  }

  tbody.addEventListener('input', recalcular);
  tbody.addEventListener('change', function (e) {
    if (e.target.classList.contains('linea-material')) {
      const opt = e.target.selectedOptions[0];
      const row = e.target.closest('.linea-row');
      if (opt && opt.value) {
        row.querySelector('.linea-tipo').value = 'material';
        if (!row.querySelector('.linea-concepto').value) {
          row.querySelector('.linea-concepto').value = opt.dataset.nombre || '';
        }
        row.querySelector('.linea-precio').value = opt.dataset.precio || 0;
      }
      recalcular();
    }
  });

  tbody.addEventListener('click', function (e) {
    const btn = e.target.closest('.btn-remove-linea');
    if (btn && tbody.querySelectorAll('.linea-row').length > 1) {
      btn.closest('.linea-row').remove();
      reindexRows();
      recalcular();
    }
  });

  btnAdd.addEventListener('click', function () {
    const first = tbody.querySelector('.linea-row');
    const clone = first.cloneNode(true);
    clone.querySelector('.linea-tipo').value = 'servicio';
    clone.querySelector('.linea-material').value = '';
    clone.querySelector('.linea-concepto').value = '';
    clone.querySelector('.linea-cantidad').value = '1';
    clone.querySelector('.linea-precio').value = '0';
    clone.querySelector('.linea-descuento').value = '0';
    clone.querySelector('.linea-iva').value = ivaDefecto;
    tbody.appendChild(clone);
    reindexRows();
    recalcular();
  });

  recalcular();
});
</script>

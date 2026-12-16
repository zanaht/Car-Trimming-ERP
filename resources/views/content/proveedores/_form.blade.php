@if($errors->any())
  <div class="alert alert-danger">
    <ul class="mb-0">
      @foreach($errors->all() as $error)
        <li>{{ $error }}</li>
      @endforeach
    </ul>
  </div>
@endif

<div class="row g-3">
  <div class="col-md-6">
    <label class="form-label fw-bold">Nombre Comercial / Empresa *</label>
    <input type="text" name="nombre" class="form-control" placeholder="Ej: Curtidos Ibéricos S.L."
      value="{{ old('nombre', $proveedor->nombre ?? '') }}" required>
  </div>
  <div class="col-md-3">
    <label class="form-label fw-bold">NIF / CIF</label>
    <input type="text" name="nif_cif" class="form-control" placeholder="B12345678"
      value="{{ old('nif_cif', $proveedor->nif_cif ?? '') }}">
  </div>
  <div class="col-md-3">
    <label class="form-label fw-bold">Categoría Principal</label>
    <select name="categoria_principal" class="form-select">
      <option value="">General</option>
      @foreach(\App\Models\Proveedor::CATEGORIAS as $cat)
        <option value="{{ $cat }}" @selected(old('categoria_principal', $proveedor->categoria_principal ?? '') === $cat)>{{ $cat }}</option>
      @endforeach
    </select>
  </div>
  <div class="col-md-4">
    <label class="form-label fw-bold">Persona de Contacto</label>
    <input type="text" name="persona_contacto" class="form-control" value="{{ old('persona_contacto', $proveedor->persona_contacto ?? '') }}">
  </div>
  <div class="col-md-4">
    <label class="form-label fw-bold">Teléfono</label>
    <input type="text" name="telefono" class="form-control" value="{{ old('telefono', $proveedor->telefono ?? '') }}">
  </div>
  <div class="col-md-4">
    <label class="form-label fw-bold">Email de Pedidos</label>
    <input type="email" name="email" class="form-control" value="{{ old('email', $proveedor->email ?? '') }}">
  </div>
  <div class="col-md-12">
    <label class="form-label fw-bold">Dirección</label>
    <input type="text" name="direccion" class="form-control" value="{{ old('direccion', $proveedor->direccion ?? '') }}">
  </div>
  <div class="col-md-12">
    <label class="form-label fw-bold">Notas (plazos de entrega, pedido mínimo, condiciones)</label>
    <textarea name="notas" rows="3" class="form-control">{{ old('notas', $proveedor->notas ?? '') }}</textarea>
  </div>
</div>

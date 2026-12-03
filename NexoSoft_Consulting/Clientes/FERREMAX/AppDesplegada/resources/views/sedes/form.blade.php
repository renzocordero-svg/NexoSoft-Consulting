{{-- SC-002: campos compartidos por el alta y la edición de sedes --}}
<div class="row g-3 mb-4">
    <div class="col-md-6">
        <label for="nombre" class="form-label fw-semibold">Nombre <span class="text-danger">*</span></label>
        <input type="text" id="nombre" name="nombre"
               class="form-control @error('nombre') is-invalid @enderror"
               value="{{ old('nombre', $sede->nombre ?? '') }}"
               placeholder="Ej: Sede Norte" maxlength="80" required autofocus>
        @error('nombre')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-6">
        <label for="direccion" class="form-label fw-semibold">Dirección</label>
        <input type="text" id="direccion" name="direccion"
               class="form-control @error('direccion') is-invalid @enderror"
               value="{{ old('direccion', $sede->direccion ?? '') }}"
               placeholder="Ej: Av. Principal 123" maxlength="150">
        @error('direccion')<div class="invalid-feedback">{{ $message }}</div>@enderror
        <div class="form-text">Se imprime en las facturas emitidas en esta sede.</div>
    </div>
</div>

<div class="mb-4">
    <div class="form-check form-switch">
        <input class="form-check-input" type="checkbox" role="switch" id="activo" name="activo"
               {{ old('activo', $sede->activo ?? true) ? 'checked' : '' }}>
        <label class="form-check-label fw-semibold" for="activo">Sede activa</label>
    </div>
    <div class="form-text">En una sede inactiva no se puede iniciar sesión, vender ni mover stock. Su historial se conserva.</div>
</div>

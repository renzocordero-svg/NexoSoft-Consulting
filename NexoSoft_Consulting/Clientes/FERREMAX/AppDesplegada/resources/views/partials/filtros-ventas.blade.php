@php
    $desde = old('fecha_desde', $filtros['fecha_desde'] ?? '');
    $hasta = old('fecha_hasta', $filtros['fecha_hasta'] ?? '');
    $vendedor = old('usuario_id', $filtros['usuario_id'] ?? '');
@endphp
<form method="GET" class="card border-0 shadow-sm p-3 mb-4 d-print-none">
<div class="row g-3 align-items-end">
<div class="col-md-2"><label for="fecha_desde" class="form-label">Desde</label><input id="fecha_desde" name="fecha_desde" type="date" class="form-control" value="{{ is_string($desde) ? $desde : '' }}"></div>
<div class="col-md-2">
    <label for="fecha_hasta" class="form-label">Hasta</label>
    <input id="fecha_hasta" name="fecha_hasta" type="date"
           @class(['form-control', 'is-invalid' => $errors->has('fecha_hasta')])
           value="{{ is_string($hasta) ? $hasta : '' }}"
           @error('fecha_hasta') aria-invalid="true" aria-describedby="fecha-hasta-error" @enderror>
    @error('fecha_hasta')
        <div id="fecha-hasta-error" class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>
@if(auth()->user()->isAdmin())<div class="col-md-3"><label for="usuario_id" class="form-label">Vendedor</label><select id="usuario_id" name="usuario_id" class="form-select"><option value="">Todos</option>@foreach($usuarios as $u)<option value="{{ $u->id }}" @selected(is_scalar($vendedor) && (string) $vendedor === (string) $u->id)>{{ $u->nombre_usuario }}</option>@endforeach</select></div>
{{-- SC-002 --}}<div class="col-md-2"><label for="sede_id" class="form-label">Sede</label><select id="sede_id" name="sede_id" class="form-select"><option value="todas" @selected(($filtros['sede_id']??null)==='todas')>Todas las sedes</option>@foreach($sedes as $s)<option value="{{ $s->id }}" @selected((string)($filtros['sede_id']??'')===(string)$s->id)>{{ $s->nombre }}</option>@endforeach</select></div>@endif
<div class="col-md-3"><button class="btn btn-primary">Filtrar</button> <a href="{{ url()->current() }}" class="btn btn-outline-secondary">Limpiar</a></div>
</div></form>

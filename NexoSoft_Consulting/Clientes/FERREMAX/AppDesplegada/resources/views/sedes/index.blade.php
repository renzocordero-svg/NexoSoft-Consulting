@extends('layouts.app')

@section('title', 'Sedes')

@section('content')

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold mb-0"><i class="bi bi-shop me-2 text-warning"></i>Sedes</h3>
        <p class="text-muted mb-0 small">Locales de la ferretería · Solo administradores</p>
    </div>
    <a href="{{ route('sedes.create') }}" class="btn btn-warning fw-semibold">
        <i class="bi bi-plus-circle me-1"></i>Nueva sede
    </a>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-dark">
                    <tr>
                        <th>Nombre</th>
                        <th>Dirección</th>
                        <th class="text-center">Vendedores activos</th>
                        <th class="text-center">Ventas</th>
                        <th class="text-center">Estado</th>
                        <th class="text-center">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($sedes as $sede)
                    <tr>
                        <td class="fw-semibold">
                            {{ $sede->nombre }}
                            @if($sedeActiva && $sede->id === $sedeActiva->id)
                                <span class="badge bg-info text-dark ms-1">Sede actual</span>
                            @endif
                        </td>
                        <td class="text-muted small">{{ $sede->direccion ?? '—' }}</td>
                        <td class="text-center">{{ $sede->vendedores_count }}</td>
                        <td class="text-center">{{ $sede->ventas_count }}</td>
                        <td class="text-center">
                            @if($sede->activo)
                                <span class="badge bg-success">Activa</span>
                            @else
                                <span class="badge bg-secondary">Inactiva</span>
                            @endif
                        </td>
                        <td class="text-center">
                            <div class="d-flex gap-1 justify-content-center">
                                <a href="{{ route('sedes.edit', $sede) }}" class="btn btn-sm btn-outline-primary" title="Editar">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <form method="POST" action="{{ route('sedes.destroy', $sede) }}" class="form-toggle-estado d-inline">
                                    @csrf
                                    @method('DELETE')
                                    @if($sede->activo)
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Desactivar"
                                                data-confirm="¿Desactivar «{{ $sede->nombre }}»? Sus vendedores no podrán iniciar sesión hasta que los asignes a otra sede.">
                                            <i class="bi bi-slash-circle"></i>
                                        </button>
                                    @else
                                        <button type="submit" class="btn btn-sm btn-outline-success" title="Reactivar"
                                                data-confirm="¿Reactivar «{{ $sede->nombre }}»?">
                                            <i class="bi bi-check-circle"></i>
                                        </button>
                                    @endif
                                </form>
                            </div>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
document.querySelectorAll('.form-toggle-estado').forEach(form => {
    form.addEventListener('submit', e => {
        e.preventDefault();
        if (confirm(form.querySelector('button[type="submit"]').dataset.confirm)) {
            form.submit();
        }
    });
});
</script>
@endpush

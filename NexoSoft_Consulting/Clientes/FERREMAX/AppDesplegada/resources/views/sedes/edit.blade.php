@extends('layouts.app')

@section('title', 'Editar Sede')

@section('content')

<div class="d-flex align-items-center gap-2 mb-4">
    <a href="{{ route('sedes.index') }}" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left"></i>
    </a>
    <div>
        <h3 class="fw-bold mb-0">Editar Sede</h3>
        <p class="text-muted mb-0 small">{{ $sede->nombre }}</p>
    </div>
</div>

<div class="card border-0 shadow-sm" style="max-width: 700px;">
    <div class="card-body p-4">
        <form method="POST" action="{{ route('sedes.update', $sede) }}" novalidate>
            @csrf
            @method('PUT')
            @include('sedes.form')
            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-warning fw-semibold px-4">
                    <i class="bi bi-floppy me-1"></i>Guardar cambios
                </button>
                <a href="{{ route('sedes.index') }}" class="btn btn-outline-secondary px-4">Cancelar</a>
            </div>
        </form>
    </div>
</div>

@endsection

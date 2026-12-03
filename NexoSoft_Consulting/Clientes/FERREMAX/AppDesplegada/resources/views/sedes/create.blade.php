@extends('layouts.app')

@section('title', 'Nueva Sede')

@section('content')

<div class="d-flex align-items-center gap-2 mb-4">
    <a href="{{ route('sedes.index') }}" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left"></i>
    </a>
    <div>
        <h3 class="fw-bold mb-0">Nueva Sede</h3>
        <p class="text-muted mb-0 small">Todos los productos empiezan con stock 0 en la nueva sede.</p>
    </div>
</div>

<div class="card border-0 shadow-sm" style="max-width: 700px;">
    <div class="card-body p-4">
        <form method="POST" action="{{ route('sedes.store') }}" novalidate>
            @csrf
            @include('sedes.form')
            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-warning fw-semibold px-4">
                    <i class="bi bi-floppy me-1"></i>Guardar sede
                </button>
                <a href="{{ route('sedes.index') }}" class="btn btn-outline-secondary px-4">Cancelar</a>
            </div>
        </form>
    </div>
</div>

@endsection

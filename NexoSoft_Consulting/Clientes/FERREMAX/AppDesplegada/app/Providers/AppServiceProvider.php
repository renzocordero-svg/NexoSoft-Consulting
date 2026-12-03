<?php

namespace App\Providers;

use App\Models\Sede;
use App\Support\SedeActiva;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Paginator::useBootstrapFive();

        // SC-002: el layout muestra la sede activa y, al administrador, el selector de sedes.
        View::composer('layouts.app', function ($view) {
            $user = auth()->user();
            $view->with([
                'sedeActiva' => $user ? SedeActiva::get() : null,
                'sedesDisponibles' => $user?->isAdmin() ? Sede::activas()->get(['id', 'nombre']) : collect(),
            ]);
        });
    }
}

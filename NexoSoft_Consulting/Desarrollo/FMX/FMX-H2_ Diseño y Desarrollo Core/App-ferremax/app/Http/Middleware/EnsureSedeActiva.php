<?php

namespace App\Http\Middleware;

use App\Models\Sede;
use App\Models\User;
use App\Support\SedeActiva;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * SC-002: garantiza que cada petición autenticada tenga una sede activa válida.
 * - Vendedor: siempre trabaja en su sede asignada; si no tiene o está desactivada, se cierra la sesión.
 * - Administrador: conserva la sede elegida; si falta (p. ej. entró con "recordar sesión")
 *   o fue desactivada, se usa su sede predeterminada o la primera sede activa.
 */
class EnsureSedeActiva
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        $sede = $user->isAdmin() ? $this->sedeAdmin($user) : $this->sedeVendedor($user);

        if (! $sede) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'sede_id' => $user->isAdmin()
                    ? 'No hay sedes activas.'
                    : 'Tu usuario no tiene una sede activa asignada. Contacta al administrador.',
            ]);
        }

        SedeActiva::establecer($sede);

        return $next($request);
    }

    private function sedeVendedor(User $user): ?Sede
    {
        return $this->activa($user->sede_id);
    }

    private function sedeAdmin(User $user): ?Sede
    {
        return $this->activa(session(SedeActiva::CLAVE))
            ?? $this->activa($user->sede_id)
            ?? Sede::where('activo', true)->orderBy('id')->first();
    }

    // Se consulta siempre la base: el estado de la sede puede cambiar durante la sesión.
    private function activa($id): ?Sede
    {
        return $id ? Sede::where('activo', true)->find($id) : null;
    }
}

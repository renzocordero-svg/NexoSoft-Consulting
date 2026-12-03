<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Sede;
use App\Models\User;
use App\Support\SedeActiva;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{
    public function showLoginForm()
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        $sedes = Sede::activas()->get(['id', 'nombre']);

        return view('auth.login', compact('sedes'));
    }

    public function login(Request $request)
    {
        $request->validate([
            'nombre_usuario' => ['required', 'string'],
            'password' => ['required', 'string'],
            // SC-002: se inicia sesión en una sede activa.
            'sede_id' => ['required', 'integer', Rule::exists('sedes', 'id')->where('activo', true)],
        ], [
            'sede_id.required' => 'Selecciona la sede en la que vas a trabajar.',
            'sede_id.exists' => 'La sede seleccionada no está disponible.',
        ]);

        $this->checkRateLimit($request);

        // SC-17 (CU1 3.2.3): el aviso de cuenta inactiva solo sale con la contraseña correcta,
        // así no revela qué usuarios existen, y no suma un intento fallido.
        $usuario = User::where('nombre_usuario', $request->nombre_usuario)->first();
        if ($usuario && ! $usuario->activo && Hash::check($request->password, $usuario->password)) {
            throw ValidationException::withMessages([
                'nombre_usuario' => 'Tu cuenta está inactiva. Comunícate con el administrador.',
            ]);
        }

        $credentials = [
            'nombre_usuario' => $request->nombre_usuario,
            'password' => $request->password,
            'activo' => true,
        ];

        // SC-002: se validan las credenciales sin abrir sesión, para comprobar la sede antes de autenticar.
        // SC-17: sin "recordarme"; la sesión vence por inactividad (config/session.php).
        if (! Auth::validate($credentials)) {
            RateLimiter::hit($this->throttleKey($request), 300);

            $remaining = 3 - RateLimiter::attempts($this->throttleKey($request));

            throw ValidationException::withMessages([
                'nombre_usuario' => $remaining > 0
                    ? "Credenciales incorrectas. Te quedan {$remaining} intento(s)."
                    : 'Credenciales incorrectas.',
            ]);
        }

        $user = Auth::getLastAttempted();
        $sede = Sede::findOrFail($request->integer('sede_id'));

        // El vendedor solo puede entrar a su sede; el administrador puede elegir cualquiera.
        if (! $user->isAdmin() && $user->sede_id !== $sede->id) {
            throw ValidationException::withMessages([
                'sede_id' => 'Tu usuario no está asignado a la sede seleccionada.',
            ]);
        }

        RateLimiter::clear($this->throttleKey($request));
        Auth::login($user);
        $request->session()->regenerate();
        SedeActiva::establecer($sede);

        Log::info('Inicio de sesión', ['usuario_id' => Auth::id(), 'sede_id' => $sede->id]);

        return redirect()->intended(route('dashboard'));
    }

    private function throttleKey(Request $request): string
    {
        return Str::lower($request->nombre_usuario).'|'.$request->ip();
    }

    private function checkRateLimit(Request $request): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey($request), 3)) {
            return;
        }

        $seconds = RateLimiter::availableIn($this->throttleKey($request));

        throw ValidationException::withMessages([
            'nombre_usuario' => "Demasiados intentos fallidos. Espera {$seconds} segundo(s) antes de volver a intentarlo.",
        ]);
    }
}

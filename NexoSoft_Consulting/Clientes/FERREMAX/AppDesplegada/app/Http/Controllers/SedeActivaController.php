<?php

namespace App\Http\Controllers;

use App\Models\Sede;
use App\Support\SedeActiva;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

// SC-002: cambio de sede de trabajo del administrador sin cerrar sesión.
class SedeActivaController extends Controller
{
    public function __invoke(Request $request)
    {
        $data = $request->validate([
            'sede_id' => ['required', 'integer', Rule::exists('sedes', 'id')->where('activo', true)],
        ], ['sede_id.exists' => 'La sede seleccionada no está disponible.']);

        $sede = Sede::findOrFail($data['sede_id']);
        SedeActiva::establecer($sede);

        return back()->with('success', "Ahora trabajas en {$sede->nombre}.");
    }
}

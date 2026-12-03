<?php

namespace App\Http\Controllers;

use App\Http\Requests\SedeRequest;
use App\Models\Sede;
use App\Support\SedeActiva;

// SC-002: alta, edición y baja lógica de sedes. Las sedes nunca se borran porque
// tienen ventas, movimientos y stock asociados.
class SedeController extends Controller
{
    private const ULTIMA_SEDE = 'Debe quedar al menos una sede activa.';

    public function index()
    {
        $sedes = Sede::withCount([
            'usuarios as vendedores_count' => fn ($q) => $q->where('rol', 'vendedor')->where('activo', true),
            'ventas',
        ])->orderBy('nombre')->get();
        $sedeActiva = SedeActiva::get();

        return view('sedes.index', compact('sedes', 'sedeActiva'));
    }

    public function create()
    {
        return view('sedes.create');
    }

    public function store(SedeRequest $request)
    {
        // El evento created del modelo crea las filas de stock en 0 para todos los productos.
        Sede::create($request->validated());

        return redirect()->route('sedes.index')->with('success', 'Sede creada correctamente.');
    }

    public function edit(Sede $sede)
    {
        return view('sedes.edit', compact('sede'));
    }

    public function update(SedeRequest $request, Sede $sede)
    {
        $datos = $request->validated();
        if ($sede->activo && ! $datos['activo'] && $this->esUltimaActiva($sede)) {
            return back()->withInput()->with('error', self::ULTIMA_SEDE);
        }
        $sede->update($datos);

        return redirect()->route('sedes.index')->with('success', 'Sede actualizada correctamente.');
    }

    // Igual que en usuarios, "eliminar" alterna entre activa e inactiva.
    public function destroy(Sede $sede)
    {
        if ($sede->activo && $this->esUltimaActiva($sede)) {
            return back()->with('error', self::ULTIMA_SEDE);
        }
        $sede->update(['activo' => ! $sede->activo]);

        return redirect()->route('sedes.index')
            ->with('success', $sede->activo ? 'Sede reactivada correctamente.' : 'Sede desactivada. Sus vendedores no podrán iniciar sesión hasta reasignarlos.');
    }

    private function esUltimaActiva(Sede $sede): bool
    {
        return ! Sede::where('activo', true)->whereKeyNot($sede->id)->exists();
    }
}

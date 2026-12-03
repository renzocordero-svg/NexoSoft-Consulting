<?php

namespace App\Http\Controllers;

use App\Models\Venta;
use App\Support\SedeActiva;

class FacturaController extends Controller
{
    public function __invoke(Venta $venta)
    {
        // SC-002: el vendedor solo ve sus propias facturas de la sede activa; el administrador ve todas.
        abort_unless(auth()->user()->isAdmin() || ($venta->usuario_id === auth()->id() && (int) $venta->sede_id === SedeActiva::id()), 403);
        $venta->load(['detalles.producto', 'factura', 'usuario', 'sede']);
        abort_unless($venta->factura, 404);

        return view('ventas.show', compact('venta'));
    }
}

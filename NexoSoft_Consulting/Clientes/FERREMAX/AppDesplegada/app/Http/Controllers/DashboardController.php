<?php

namespace App\Http\Controllers;

use App\Models\Producto;
use App\Support\SedeActiva;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $sede = SedeActiva::get();

        // SC-16: la consulta estaba dentro de la vista; ahora la arma el controlador
        // y solo se ejecuta para el administrador, que es el único que ve el aviso.
        // SC-002: el aviso se refiere al stock de la sede activa.
        $bajoStock = $user->isAdmin()
            ? Producto::conStockDe($sede->id)
                ->where('productos.activo', true)
                ->bajoStockMinimo()
                ->orderBy('productos.nombre')
                ->get()
            : collect();

        return view('dashboard.index', compact('user', 'sede', 'bajoStock'));
    }
}

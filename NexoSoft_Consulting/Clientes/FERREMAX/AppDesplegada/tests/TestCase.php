<?php

namespace Tests;

use App\Models\Producto;
use App\Models\Sede;
use App\Models\StockSede;
use App\Models\User;
use App\Services\VentaService;
use Illuminate\Support\Facades\Hash;

abstract class TestCase extends \Illuminate\Foundation\Testing\TestCase
{
    /** SC-002: sin nombre devuelve la sede principal que crea la migración. */
    protected function sede(?string $nombre = null): Sede
    {
        return $nombre === null ? Sede::principal() : Sede::create(['nombre' => $nombre, 'activo' => true]);
    }

    /** Los vendedores quedan en la sede principal salvo que se indique otra; el administrador no tiene sede. */
    protected function usuario(string $rol = 'admin', string $nombre = 'admin', ?Sede $sede = null): User
    {
        $sedeId = $sede?->id ?? ($rol === 'vendedor' ? $this->sede()->id : null);

        return User::create(['nombre_usuario' => $nombre, 'password' => Hash::make('admin123'), 'rol' => $rol, 'sede_id' => $sedeId, 'activo' => true]);
    }

    /** 'cantidad_stock' (10 por defecto) se carga en la sede indicada o en la principal. */
    protected function producto(array $datos = [], ?Sede $sede = null): Producto
    {
        $cantidad = $datos['cantidad_stock'] ?? 10;
        unset($datos['cantidad_stock']);
        $producto = Producto::create(array_merge(['nombre' => 'Martillo', 'proveedor' => 'Stanley', 'stock_minimo' => 3, 'precio_unitario' => '25.99', 'precio_costo' => '15.50', 'categoria' => 'Herramientas', 'activo' => true], $datos));
        StockSede::where('producto_id', $producto->id)->where('sede_id', ($sede ?? $this->sede())->id)->update(['cantidad_stock' => $cantidad]);

        return $producto;
    }

    protected function vender(User $u, Producto $p, int $n = 1, ?Sede $sede = null)
    {
        return app(VentaService::class)->procesarVenta([['producto_id' => $p->id, 'cantidad' => $n]], $u->id, ($sede ?? $u->sede ?? $this->sede())->id);
    }

    protected function stock(Producto $p, ?Sede $sede = null): int
    {
        return $p->stockEn(($sede ?? $this->sede())->id);
    }
}

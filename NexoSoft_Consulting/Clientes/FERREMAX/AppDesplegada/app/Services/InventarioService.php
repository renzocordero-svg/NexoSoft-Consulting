<?php

namespace App\Services;

use App\Models\MovimientoStock;
use App\Models\Producto;
use App\Models\Sede;
use App\Models\StockSede;
use Illuminate\Support\Facades\DB;

class InventarioService
{
    /** SC-002: el movimiento afecta solo el stock de la sede indicada. */
    public function mover(int $id, string $tipo, int $cantidad, string $motivo, int $usuario, int $sede): void
    {
        if (! in_array($tipo, ['entrada', 'salida']) || $cantidad < 1 || ! in_array($motivo, ['compra', 'ajuste'])) {
            throw new \RuntimeException('Movimiento inválido.');
        }
        DB::transaction(function () use ($id, $tipo, $cantidad, $motivo, $usuario, $sede) {
            // Orden de bloqueo: producto y luego stock de la sede (igual que en VentaService).
            $p = Producto::whereKey($id)->lockForUpdate()->firstOrFail();
            if (! $p->activo) {
                throw new \RuntimeException('El producto está inactivo.');
            }
            if (! Sede::whereKey($sede)->where('activo', true)->exists()) {
                throw new \RuntimeException('La sede no está activa.');
            }
            $stock = StockSede::where('producto_id', $id)->where('sede_id', $sede)->lockForUpdate()->first()
                ?? StockSede::create(['producto_id' => $id, 'sede_id' => $sede, 'cantidad_stock' => 0]);
            $nuevo = $stock->cantidad_stock + ($tipo === 'entrada' ? $cantidad : -$cantidad);
            if ($nuevo < 0 || $nuevo > 2147483647) {
                throw new \RuntimeException('La cantidad supera el stock disponible en la sede o el límite admitido.');
            }
            $stock->update(['cantidad_stock' => $nuevo]);
            MovimientoStock::create(['producto_id' => $id, 'sede_id' => $sede, 'tipo' => $tipo, 'cantidad' => $cantidad, 'motivo' => $motivo, 'usuario_id' => $usuario, 'fecha_hora' => now()]);
        }, 5);
    }
}

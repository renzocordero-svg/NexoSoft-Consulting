<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Producto extends Model
{
    use HasFactory;

    // SC-002: el stock ya no es una columna del producto; se guarda por sede en stock_sedes.
    // cantidad_stock solo existe como atributo calculado cuando la consulta usa conStockDe().
    protected $fillable = [
        'nombre',
        'proveedor',
        'precio_unitario',
        'precio_costo',
        'categoria',
        'ubicacion',
        'stock_minimo',
        'activo',
    ];

    protected $casts = [
        'precio_unitario' => 'decimal:2',
        'precio_costo' => 'decimal:2',
        'cantidad_stock' => 'integer',
        'activo' => 'boolean',
    ];

    protected static function booted(): void
    {
        // Un producto nuevo tiene una fila de stock (en 0) en cada sede.
        static::created(function (Producto $producto) {
            $ahora = now();
            DB::table('stock_sedes')->insertUsing(
                ['producto_id', 'sede_id', 'cantidad_stock', 'created_at', 'updated_at'],
                DB::table('sedes')->selectRaw('?, id, 0, ?, ?', [$producto->id, $ahora, $ahora])
            );
        });
    }

    public function detalleVentas()
    {
        return $this->hasMany(DetalleVenta::class);
    }

    public function movimientosStock()
    {
        return $this->hasMany(MovimientoStock::class);
    }

    public function stocks()
    {
        return $this->hasMany(StockSede::class);
    }

    public function stockEn(int $sedeId): int
    {
        return (int) $this->stocks()->where('sede_id', $sedeId)->value('cantidad_stock');
    }

    /**
     * Agrega el atributo cantidad_stock con las existencias de la sede indicada.
     * Las columnas de productos deben calificarse (productos.nombre) en el resto de la consulta.
     */
    public function scopeConStockDe(Builder $query, int $sedeId): Builder
    {
        return $query
            ->leftJoin('stock_sedes as stock_sede', function ($join) use ($sedeId) {
                $join->on('stock_sede.producto_id', '=', 'productos.id')
                    ->where('stock_sede.sede_id', '=', $sedeId);
            })
            ->select('productos.*')
            ->selectRaw('COALESCE(stock_sede.cantidad_stock, 0) AS cantidad_stock');
    }

    /** Requiere conStockDe(). */
    public function scopeBajoStockMinimo(Builder $query): Builder
    {
        return $query->whereRaw('COALESCE(stock_sede.cantidad_stock, 0) <= productos.stock_minimo');
    }

    /** Requiere conStockDe(). */
    public function scopeConExistencias(Builder $query): Builder
    {
        return $query->whereRaw('COALESCE(stock_sede.cantidad_stock, 0) > 0');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Sede extends Model
{
    use HasFactory;

    protected $fillable = [
        'nombre',
        'direccion',
        'activo',
    ];

    protected $casts = [
        'activo' => 'boolean',
    ];

    protected static function booted(): void
    {
        // Mantiene la regla "una fila de stock por cada par producto-sede": una sede nueva empieza en 0.
        static::created(function (Sede $sede) {
            $ahora = now();
            DB::table('stock_sedes')->insertUsing(
                ['producto_id', 'sede_id', 'cantidad_stock', 'created_at', 'updated_at'],
                DB::table('productos')->selectRaw('id, ?, 0, ?, ?', [$sede->id, $ahora, $ahora])
            );
        });
    }

    /** La sede creada por la migración, donde quedaron los datos anteriores a SC-002. */
    public static function principal(): self
    {
        return static::query()->orderBy('id')->firstOrFail();
    }

    public function scopeActivas(Builder $query): Builder
    {
        return $query->where('activo', true)->orderBy('nombre');
    }

    public function usuarios()
    {
        return $this->hasMany(User::class);
    }

    public function ventas()
    {
        return $this->hasMany(Venta::class);
    }

    public function stocks()
    {
        return $this->hasMany(StockSede::class);
    }
}

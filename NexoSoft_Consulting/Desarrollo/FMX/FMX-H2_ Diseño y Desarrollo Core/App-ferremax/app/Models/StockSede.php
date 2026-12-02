<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockSede extends Model
{
    protected $table = 'stock_sedes';

    protected $fillable = [
        'producto_id',
        'sede_id',
        'cantidad_stock',
    ];

    protected $casts = [
        'producto_id' => 'integer',
        'sede_id' => 'integer',
        'cantidad_stock' => 'integer',
    ];

    public function producto()
    {
        return $this->belongsTo(Producto::class);
    }

    public function sede()
    {
        return $this->belongsTo(Sede::class);
    }
}

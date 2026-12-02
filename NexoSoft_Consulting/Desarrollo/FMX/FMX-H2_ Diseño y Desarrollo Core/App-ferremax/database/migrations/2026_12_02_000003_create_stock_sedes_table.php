<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// SC-002: el stock deja de ser un único número por producto y pasa a llevarse por sede.
// Existe una fila por cada par producto-sede; el stock que había se asigna a la sede principal.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_sedes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('producto_id')->constrained('productos')->cascadeOnDelete();
            $table->foreignId('sede_id')->constrained('sedes')->cascadeOnDelete();
            $table->unsignedInteger('cantidad_stock')->default(0);
            $table->timestamps();
            $table->unique(['producto_id', 'sede_id']);
        });

        $sedes = DB::table('sedes')->orderBy('id')->pluck('id')->map(fn ($id) => (int) $id);
        $principal = $sedes->first();
        $ahora = now();

        DB::table('productos')->select('id', 'cantidad_stock')->orderBy('id')->chunk(200, function ($productos) use ($sedes, $principal, $ahora) {
            $filas = [];
            foreach ($productos as $producto) {
                foreach ($sedes as $sede) {
                    $filas[] = [
                        'producto_id' => $producto->id,
                        'sede_id' => $sede,
                        'cantidad_stock' => $sede === $principal ? $producto->cantidad_stock : 0,
                        'created_at' => $ahora,
                        'updated_at' => $ahora,
                    ];
                }
            }
            DB::table('stock_sedes')->insert($filas);
        });

        Schema::table('productos', function (Blueprint $table) {
            $table->dropColumn('cantidad_stock');
        });
    }

    public function down(): void
    {
        Schema::table('productos', function (Blueprint $table) {
            $table->unsignedInteger('cantidad_stock')->default(0)->after('proveedor');
        });

        // Al volver a un solo stock por producto se suman las existencias de todas las sedes.
        DB::table('stock_sedes')
            ->selectRaw('producto_id, SUM(cantidad_stock) AS total')
            ->groupBy('producto_id')
            ->orderBy('producto_id')
            ->get()
            ->each(fn ($fila) => DB::table('productos')->where('id', $fila->producto_id)->update(['cantidad_stock' => (int) $fila->total]));

        Schema::dropIfExists('stock_sedes');
    }
};

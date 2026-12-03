<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// SC-002: sedes de la ferretería. Se crea una sede inicial para que las instalaciones
// existentes sigan funcionando: el stock, las ventas y los vendedores actuales se asignan a ella.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sedes', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 80)->unique();
            $table->string('direccion', 150)->nullable();
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        DB::table('sedes')->insert([
            'nombre' => 'Sede Principal',
            'activo' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('sedes');
    }
};

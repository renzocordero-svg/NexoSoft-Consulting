<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// SC-002: cada vendedor pertenece a una sede (el administrador puede no tenerla) y cada venta
// y movimiento de stock queda registrado en la sede donde ocurrió.
return new class extends Migration
{
    private array $tablasOperativas = ['ventas', 'movimiento_stocks'];

    public function up(): void
    {
        $principal = DB::table('sedes')->orderBy('id')->value('id');

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('sede_id')->nullable()->after('rol')->constrained('sedes')->restrictOnDelete();
        });
        DB::table('users')->where('rol', 'vendedor')->update(['sede_id' => $principal]);

        foreach ($this->tablasOperativas as $tabla) {
            // Se agrega como nullable para poder rellenar los registros existentes y luego se vuelve obligatoria.
            Schema::table($tabla, function (Blueprint $table) {
                $table->foreignId('sede_id')->nullable()->after('usuario_id')->constrained('sedes')->restrictOnDelete();
            });
            DB::table($tabla)->update(['sede_id' => $principal]);
            Schema::table($tabla, function (Blueprint $table) {
                $table->unsignedBigInteger('sede_id')->nullable(false)->change();
            });
        }
    }

    public function down(): void
    {
        foreach ([...$this->tablasOperativas, 'users'] as $tabla) {
            Schema::table($tabla, function (Blueprint $table) {
                $table->dropConstrainedForeignId('sede_id');
            });
        }
    }
};

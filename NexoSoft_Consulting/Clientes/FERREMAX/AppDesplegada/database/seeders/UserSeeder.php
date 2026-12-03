<?php

namespace Database\Seeders;

use App\Models\Sede;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(
            ['nombre_usuario' => 'admin'],
            ['password' => Hash::make('admin123'), 'rol' => 'admin', 'activo' => true]
        );

        // SC-002: el vendedor de prueba trabaja en la sede principal.
        User::firstOrCreate(
            ['nombre_usuario' => 'vendedor1'],
            ['password' => Hash::make('vendedor123'), 'rol' => 'vendedor', 'sede_id' => Sede::principal()->id, 'activo' => true]
        );
    }
}

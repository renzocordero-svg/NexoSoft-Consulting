<?php

namespace Database\Seeders;

use App\Models\Sede;
use Illuminate\Database\Seeder;

// SC-002: la migración ya crea "Sede Principal"; se agrega una segunda sede de demostración.
class SedeSeeder extends Seeder
{
    public function run(): void
    {
        Sede::firstOrCreate(['nombre' => 'Sede Principal'], ['activo' => true]);
        Sede::firstOrCreate(['nombre' => 'Sede Norte'], ['activo' => true]);
    }
}

<?php

namespace Database\Seeders;

use App\Models\Usuario;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

// Los dos usuarios de la demo (salen en la pantalla de login cuando APP_DEMO=true)
class UsuariosSeeder extends Seeder
{
    public function run(): void
    {
        Usuario::create([
            'nombre' => 'Carlos García',
            'email' => 'admin@stockpyme.test',
            'password_hash' => Hash::make('demo1234'),
            'rol' => 'admin',
        ]);

        Usuario::create([
            'nombre' => 'Ana López',
            'email' => 'empleado@stockpyme.test',
            'password_hash' => Hash::make('demo1234'),
            'rol' => 'empleado',
        ]);
    }
}

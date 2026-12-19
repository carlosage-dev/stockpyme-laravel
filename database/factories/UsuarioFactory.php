<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

// FACTORY: fabrica usuarios con datos inventados. Se usa en los tests:
//   Usuario::factory()->create()            -> un empleado
//   Usuario::factory()->admin()->create()   -> un administrador
class UsuarioFactory extends Factory
{
    public function definition(): array
    {
        return [
            'nombre' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'password_hash' => Hash::make('demo1234'),
            'rol' => 'empleado',
        ];
    }

    public function admin(): static
    {
        return $this->state(['rol' => 'admin']);
    }
}

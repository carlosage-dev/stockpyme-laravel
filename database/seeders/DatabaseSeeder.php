<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

// SEEDERS: rellenan la base de datos con datos de prueba.
// "php artisan db:seed" ejecuta este, que llama a los demás en orden.
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            UsuariosSeeder::class,
            InventarioSeeder::class,
            DocumentosSeeder::class,
        ]);

        // Datos de ejemplo (un año de movimientos, facturas...) para la demo.
        // En los tests NO: los tests cuentan con los datos de prueba justos de arriba.
        if (!app()->runningUnitTests()) {
            $this->call(EjemplosSeeder::class);
        }
    }
}

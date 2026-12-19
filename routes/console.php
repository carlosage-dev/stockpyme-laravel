<?php

use App\Models\Usuario;
use Illuminate\Support\Facades\Artisan;

// COMANDOS PROPIOS para la terminal: php artisan app:preparar-bd
// Lo ejecuta el contenedor de Docker cada vez que arranca (ver docker/arrancar.sh):
// crea las tablas que falten y, si la base de datos está vacía, mete los datos de prueba.
Artisan::command('app:preparar-bd', function () {
    $this->call('migrate', ['--force' => true]);

    if (Usuario::count() == 0) {
        $this->info('La base de datos está vacía: cargo los datos de prueba.');
        $this->call('db:seed', ['--force' => true]);
    }
})->purpose('Crea las tablas y, si no hay usuarios, carga los datos de prueba');

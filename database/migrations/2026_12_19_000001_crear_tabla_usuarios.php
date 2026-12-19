<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// MIGRACIÓN = el CREATE TABLE escrito en PHP.
// "php artisan migrate" ejecuta up() de las migraciones que falten (en orden de nombre)
// y apunta cuáles ha hecho en la tabla "migrations". down() deshace lo de up().
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('usuarios', function (Blueprint $table) {
            $table->id('id_usuario');                         // INT autoincremental y clave primaria
            $table->string('nombre', 100);
            $table->string('email', 150)->unique();
            $table->string('password_hash');                  // nunca la contraseña: solo su hash
            $table->enum('rol', ['admin', 'empleado'])->default('empleado');
            $table->dateTime('fecha_alta')->useCurrent();     // DEFAULT CURRENT_TIMESTAMP
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('usuarios');
    }
};

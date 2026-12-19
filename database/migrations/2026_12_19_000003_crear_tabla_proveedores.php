<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('proveedores', function (Blueprint $table) {
            $table->id('id_proveedor');
            $table->string('nombre', 150);
            $table->string('cif', 15)->unique();
            $table->string('contacto', 100)->nullable();      // persona con la que hablamos
            $table->string('email', 150)->nullable();
            $table->string('telefono', 20)->nullable();
            $table->string('direccion')->nullable();
            $table->dateTime('fecha_alta')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('proveedores');
    }
};

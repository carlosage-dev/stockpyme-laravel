<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Registro de cada Excel importado
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('importaciones', function (Blueprint $table) {
            $table->id('id_importacion');
            $table->string('nombre_archivo');
            $table->dateTime('fecha')->useCurrent();
            $table->integer('filas_ok')->default(0);
            $table->integer('filas_error')->default(0);
            $table->foreignId('id_usuario')->nullable()->constrained('usuarios', 'id_usuario')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('importaciones');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('productos', function (Blueprint $table) {
            $table->id('id_producto');
            $table->string('codigo', 30)->unique();
            $table->string('nombre', 150);
            // Clave ajena: constrained(tabla, columna) crea el FOREIGN KEY.
            // nullOnDelete() = ON DELETE SET NULL (si se borra la categoría, el producto se queda sin ella)
            $table->foreignId('id_categoria')->nullable()->constrained('categorias', 'id_categoria')->nullOnDelete();
            $table->foreignId('id_proveedor')->nullable()->constrained('proveedores', 'id_proveedor')->nullOnDelete();
            $table->decimal('precio_compra', 10, 2)->default(0);
            $table->decimal('precio_venta', 10, 2)->default(0);
            $table->integer('stock')->default(0);
            $table->integer('stock_minimo')->default(0);
            $table->string('foto', 60)->nullable();           // archivo de la foto (NULL = sin foto)
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('productos');
    }
};

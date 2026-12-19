<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Movimientos de stock: cada entrada o salida de un producto
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('movimientos', function (Blueprint $table) {
            $table->id('id_movimiento');
            $table->foreignId('id_producto')->constrained('productos', 'id_producto')->restrictOnDelete();
            $table->enum('tipo', ['entrada', 'salida']);
            $table->integer('cantidad');
            $table->dateTime('fecha')->useCurrent();
            $table->foreignId('id_usuario')->nullable()->constrained('usuarios', 'id_usuario')->nullOnDelete();
            $table->string('observaciones')->nullable();
            // De qué pedido viene (si viene de uno): entrada al recibir una compra, salida al servir a un cliente
            $table->foreignId('id_pedido_proveedor')->nullable()->constrained('pedidos_proveedor', 'id_pedido_proveedor')->nullOnDelete();
            $table->foreignId('id_pedido_cliente')->nullable()->constrained('pedidos_cliente', 'id_pedido_cliente')->nullOnDelete();
        });

        if (DB::getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE movimientos ADD CONSTRAINT ck_movimientos_cantidad CHECK (cantidad > 0)");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('movimientos');
    }
};

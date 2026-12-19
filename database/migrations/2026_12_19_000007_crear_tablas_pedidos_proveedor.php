<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Pedido a proveedor (PC-0001/2026 = Pedido de Compra) + sus líneas
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pedidos_proveedor', function (Blueprint $table) {
            $table->id('id_pedido_proveedor');
            $table->smallInteger('anio');
            $table->integer('secuencia');
            $table->string('numero', 20)->unique();           // PC-0001/2026
            $table->date('fecha');
            $table->enum('estado', ['borrador', 'enviado', 'parcial', 'recibido', 'cerrado', 'cancelado'])->default('borrador');
            // restrictOnDelete() = ON DELETE RESTRICT: no se puede borrar un proveedor con pedidos
            $table->foreignId('id_proveedor')->constrained('proveedores', 'id_proveedor')->restrictOnDelete();
            $table->text('condiciones')->nullable();
            $table->decimal('total', 10, 2)->default(0);
            $table->foreignId('id_usuario')->nullable()->constrained('usuarios', 'id_usuario')->nullOnDelete();
            $table->dateTime('fecha_creacion')->useCurrent();
            $table->unique(['anio', 'secuencia']);
        });

        Schema::create('lineas_pedido_proveedor', function (Blueprint $table) {
            $table->id('id_linea');
            $table->foreignId('id_pedido_proveedor')->constrained('pedidos_proveedor', 'id_pedido_proveedor')->cascadeOnDelete();
            $table->integer('orden');
            $table->enum('tipo', ['producto', 'observacion']);
            $table->foreignId('id_producto')->nullable()->constrained('productos', 'id_producto')->restrictOnDelete();
            $table->string('codigo', 30)->nullable();
            $table->string('descripcion');
            $table->integer('cantidad')->nullable();          // lo que pedimos (entero: va al stock)
            $table->integer('cantidad_recibida')->default(0); // lo que ha llegado hasta ahora
            $table->decimal('precio_unitario', 10, 2)->nullable(); // precio de COMPRA
            $table->decimal('descuento', 5, 2)->default(0);
            $table->decimal('iva', 4, 2)->default(21);
            $table->unique(['id_pedido_proveedor', 'orden']);
        });

        if (DB::getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE lineas_pedido_proveedor ADD CONSTRAINT ck_lineas_pedido_proveedor_importe
                CHECK (tipo = 'observacion' OR (cantidad IS NOT NULL AND precio_unitario IS NOT NULL
                                                AND cantidad > 0 AND precio_unitario >= 0))");
            DB::statement("ALTER TABLE lineas_pedido_proveedor ADD CONSTRAINT ck_lineas_pedido_proveedor_recibida
                CHECK (cantidad_recibida >= 0 AND (cantidad IS NULL OR cantidad_recibida <= cantidad))");
            DB::statement("ALTER TABLE lineas_pedido_proveedor ADD CONSTRAINT ck_lineas_pedido_proveedor_descuento
                CHECK (descuento BETWEEN 0 AND 100)");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('lineas_pedido_proveedor');
        Schema::dropIfExists('pedidos_proveedor');
    }
};

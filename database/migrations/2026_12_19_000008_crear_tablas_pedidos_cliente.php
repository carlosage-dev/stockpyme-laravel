<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Pedido de cliente (PED-0001/2026) + sus líneas.
// id_presupuesto es UNIQUE: un presupuesto solo puede pasar a UN pedido (NULL = pedido directo)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pedidos_cliente', function (Blueprint $table) {
            $table->id('id_pedido_cliente');
            $table->smallInteger('anio');
            $table->integer('secuencia');
            $table->string('numero', 20)->unique();           // PED-0001/2026
            $table->date('fecha');
            $table->enum('estado', ['pendiente', 'parcial', 'servido', 'cancelado'])->default('pendiente');
            $table->foreignId('id_presupuesto')->nullable()->unique()->constrained('presupuestos', 'id_presupuesto')->restrictOnDelete();
            $table->foreignId('id_cliente')->nullable()->constrained('clientes', 'id_cliente')->nullOnDelete();
            $table->string('cliente_nombre', 150);
            $table->string('cliente_nif', 15)->nullable();
            $table->string('cliente_direccion')->nullable();
            $table->string('cliente_email', 150)->nullable();
            $table->string('cliente_telefono', 20)->nullable();
            $table->text('condiciones')->nullable();
            $table->decimal('total', 10, 2)->default(0);
            $table->foreignId('id_usuario')->nullable()->constrained('usuarios', 'id_usuario')->nullOnDelete();
            $table->dateTime('fecha_creacion')->useCurrent();
            $table->unique(['anio', 'secuencia']);
        });

        Schema::create('lineas_pedido_cliente', function (Blueprint $table) {
            $table->id('id_linea');
            $table->foreignId('id_pedido_cliente')->constrained('pedidos_cliente', 'id_pedido_cliente')->cascadeOnDelete();
            $table->integer('orden');
            $table->enum('tipo', ['producto', 'libre', 'observacion']);
            $table->foreignId('id_producto')->nullable()->constrained('productos', 'id_producto')->restrictOnDelete();
            $table->string('codigo', 30)->nullable();
            $table->string('descripcion');
            $table->decimal('cantidad', 10, 2)->nullable();
            $table->decimal('cantidad_servida', 10, 2)->default(0);  // lo que ya ha salido del almacén
            $table->decimal('precio_unitario', 10, 2)->nullable();   // precio de VENTA
            $table->decimal('descuento', 5, 2)->default(0);
            $table->decimal('iva', 4, 2)->default(21);
            $table->unique(['id_pedido_cliente', 'orden']);
        });

        if (DB::getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE lineas_pedido_cliente ADD CONSTRAINT ck_lineas_pedido_cliente_importe
                CHECK (tipo = 'observacion' OR (cantidad IS NOT NULL AND precio_unitario IS NOT NULL
                                                AND cantidad > 0 AND precio_unitario >= 0))");
            DB::statement("ALTER TABLE lineas_pedido_cliente ADD CONSTRAINT ck_lineas_pedido_cliente_servida
                CHECK (cantidad_servida >= 0 AND (cantidad IS NULL OR cantidad_servida <= cantidad))");
            DB::statement("ALTER TABLE lineas_pedido_cliente ADD CONSTRAINT ck_lineas_pedido_cliente_descuento
                CHECK (descuento BETWEEN 0 AND 100)");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('lineas_pedido_cliente');
        Schema::dropIfExists('pedidos_cliente');
    }
};

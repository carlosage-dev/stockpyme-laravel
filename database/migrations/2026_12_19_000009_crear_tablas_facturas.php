<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Factura (FAC-0001/2026) + sus líneas.
// Se crea desde un pedido SERVIDO: un pedido = una factura (id_pedido_cliente UNIQUE).
// Copia el cliente, las líneas y los totales, porque una factura emitida no se cambia ni se borra.
// "Vencida" no se guarda: es una factura pendiente cuyo vencimiento ya ha pasado.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('facturas', function (Blueprint $table) {
            $table->id('id_factura');
            $table->smallInteger('anio');
            $table->integer('secuencia');
            $table->string('numero', 20)->unique();           // FAC-0001/2026
            $table->date('fecha');                            // fecha de expedición
            $table->date('vencimiento');                      // hasta cuándo tiene el cliente para pagar
            $table->enum('forma_pago', ['transferencia', 'tarjeta', 'efectivo', 'recibo'])->default('transferencia');
            $table->enum('estado', ['pendiente', 'cobrada'])->default('pendiente');
            $table->date('fecha_cobro')->nullable();
            $table->foreignId('id_pedido_cliente')->unique()->constrained('pedidos_cliente', 'id_pedido_cliente')->restrictOnDelete();
            // En una factura el NIF y la dirección del cliente son obligatorios
            $table->foreignId('id_cliente')->nullable()->constrained('clientes', 'id_cliente')->nullOnDelete();
            $table->string('cliente_nombre', 150);
            $table->string('cliente_nif', 15);
            $table->string('cliente_direccion');
            $table->string('cliente_email', 150)->nullable();
            $table->string('cliente_telefono', 20)->nullable();
            $table->text('condiciones')->nullable();
            $table->decimal('base', 10, 2);
            $table->decimal('cuota_iva', 10, 2);
            $table->decimal('total', 10, 2);
            $table->foreignId('id_usuario')->nullable()->constrained('usuarios', 'id_usuario')->nullOnDelete();
            $table->dateTime('fecha_creacion')->useCurrent();
            $table->unique(['anio', 'secuencia']);
        });

        // Copia de las líneas del pedido (sin cantidad_servida)
        Schema::create('lineas_factura', function (Blueprint $table) {
            $table->id('id_linea');
            $table->foreignId('id_factura')->constrained('facturas', 'id_factura')->cascadeOnDelete();
            $table->integer('orden');
            $table->enum('tipo', ['producto', 'libre', 'observacion']);
            $table->foreignId('id_producto')->nullable()->constrained('productos', 'id_producto')->restrictOnDelete();
            $table->string('codigo', 30)->nullable();
            $table->string('descripcion');
            $table->decimal('cantidad', 10, 2)->nullable();
            $table->decimal('precio_unitario', 10, 2)->nullable();
            $table->decimal('descuento', 5, 2)->default(0);
            $table->decimal('iva', 4, 2)->default(21);
            $table->unique(['id_factura', 'orden']);
        });

        if (DB::getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE facturas ADD CONSTRAINT ck_facturas_vencimiento CHECK (vencimiento >= fecha)");
            DB::statement("ALTER TABLE facturas ADD CONSTRAINT ck_facturas_cobro
                CHECK ((estado = 'pendiente' AND fecha_cobro IS NULL) OR (estado = 'cobrada' AND fecha_cobro IS NOT NULL))");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('lineas_factura');
        Schema::dropIfExists('facturas');
    }
};

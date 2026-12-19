<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Presupuesto = cabecera (presupuestos) + sus líneas (lineas_presupuesto)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('presupuestos', function (Blueprint $table) {
            $table->id('id_presupuesto');
            $table->smallInteger('anio');                     // la numeración empieza en 1 cada año
            $table->integer('secuencia');                     // 1, 2, 3... dentro de ese año
            $table->string('numero', 20)->unique();           // lo que se ve: PTTO-0001/2026
            $table->date('fecha');
            $table->integer('validez_dias')->default(30);
            $table->enum('estado', ['borrador', 'enviado', 'aceptado', 'rechazado'])->default('borrador');
            // Cliente: enlace si está registrado + COPIA de sus datos (la "foto" del documento)
            $table->foreignId('id_cliente')->nullable()->constrained('clientes', 'id_cliente')->nullOnDelete();
            $table->string('cliente_nombre', 150);
            $table->string('cliente_nif', 15)->nullable();
            $table->string('cliente_direccion')->nullable();
            $table->string('cliente_email', 150)->nullable();
            $table->string('cliente_telefono', 20)->nullable();
            $table->text('condiciones')->nullable();          // forma de pago, plazo de entrega...
            $table->decimal('total', 10, 2)->default(0);      // con IVA, para los listados
            $table->foreignId('id_usuario')->nullable()->constrained('usuarios', 'id_usuario')->nullOnDelete();
            $table->dateTime('fecha_creacion')->useCurrent();
            $table->unique(['anio', 'secuencia']);
        });

        Schema::create('lineas_presupuesto', function (Blueprint $table) {
            $table->id('id_linea');
            // cascadeOnDelete() = ON DELETE CASCADE: al borrar el presupuesto se borran sus líneas
            $table->foreignId('id_presupuesto')->constrained('presupuestos', 'id_presupuesto')->cascadeOnDelete();
            $table->integer('orden');                         // posición en el documento: 1, 2, 3...
            $table->enum('tipo', ['producto', 'libre', 'observacion']);
            $table->foreignId('id_producto')->nullable()->constrained('productos', 'id_producto')->nullOnDelete();
            // COPIA de los datos en el momento del presupuesto
            $table->string('codigo', 30)->nullable();
            $table->string('descripcion');
            $table->decimal('cantidad', 10, 2)->nullable();   // decimal para poder poner 2,5 h de mano de obra
            $table->decimal('precio_unitario', 10, 2)->nullable();
            $table->decimal('descuento', 5, 2)->default(0);   // en %
            $table->decimal('iva', 4, 2)->default(21);
            $table->unique(['id_presupuesto', 'orden']);
        });

        // Reglas CHECK. Laravel no tiene un método para ellas, así que van en SQL.
        // Solo en MySQL / MariaDB: SQLite (la demo online y los tests) no deja añadirlas a una tabla ya creada.
        if (DB::getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE lineas_presupuesto ADD CONSTRAINT ck_lineas_presupuesto_importe
                CHECK (tipo = 'observacion' OR (cantidad IS NOT NULL AND precio_unitario IS NOT NULL
                                                AND cantidad > 0 AND precio_unitario >= 0))");
            DB::statement("ALTER TABLE lineas_presupuesto ADD CONSTRAINT ck_lineas_presupuesto_descuento
                CHECK (descuento BETWEEN 0 AND 100)");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('lineas_presupuesto');
        Schema::dropIfExists('presupuestos');
    }
};

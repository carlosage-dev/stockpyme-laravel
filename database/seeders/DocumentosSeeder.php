<?php

namespace Database\Seeders;

use App\Models\Cliente;
use App\Models\PedidoCliente;
use App\Models\PedidoProveedor;
use App\Models\Presupuesto;
use App\Models\Producto;
use App\Models\Proveedor;
use App\Models\Usuario;
use Illuminate\Database\Seeder;

// Un presupuesto, un pedido a proveedor y un pedido de cliente de ejemplo.
// Las fechas y el año de la numeración salen de HOY, así la demo siempre parece reciente.
class DocumentosSeeder extends Seeder
{
    public function run(): void
    {
        $anio = now()->year;
        $hace2dias = now()->subDays(2)->toDateString();
        $admin = Usuario::where('rol', 'admin')->first();

        // ---------- PRESUPUESTO: fíjate en el ORDEN y el TIPO de cada línea ----------
        $perez = Cliente::where('nif', 'B12345678')->first();
        $presupuesto = Presupuesto::create([
            'anio' => $anio, 'secuencia' => 1, 'numero' => 'PTTO-0001/' . $anio, 'fecha' => $hace2dias,
            'estado' => 'borrador', 'id_cliente' => $perez->id_cliente,
            'cliente_nombre' => $perez->nombre, 'cliente_nif' => $perez->nif, 'cliente_direccion' => $perez->direccion,
            'cliente_email' => $perez->email, 'cliente_telefono' => $perez->telefono,
            'condiciones' => 'Forma de pago: transferencia a 30 días. Plazo de entrega: 3 días laborables.',
            'id_usuario' => $admin->id_usuario,
        ]);
        $presupuesto->lineas()->createMany([
            self::lineaProducto(1, 'CAB-001', 2),
            ['orden' => 2, 'tipo' => 'observacion', 'descripcion' => 'Cuadro eléctrico de la planta baja:'],
            self::lineaProducto(3, 'PRO-001', 4, 10),
            ['orden' => 4, 'tipo' => 'libre', 'descripcion' => 'Mano de obra: instalación y conexionado (horas)',
             'cantidad' => 3, 'precio_unitario' => 35.00],
        ]);
        $presupuesto->update(['total' => $presupuesto->calcularTotales()['total']]);

        // ---------- PEDIDO A PROVEEDOR (PC = Pedido de Compra), enviado y sin recibir ----------
        $compra = PedidoProveedor::create([
            'anio' => $anio, 'secuencia' => 1, 'numero' => 'PC-0001/' . $anio, 'fecha' => $hace2dias,
            'estado' => 'enviado', 'id_proveedor' => Proveedor::where('cif', 'B87654321')->value('id_proveedor'),
            'condiciones' => 'Entregar en almacén de 8:00 a 14:00.', 'id_usuario' => $admin->id_usuario,
        ]);
        $compra->lineas()->createMany([
            self::lineaProducto(1, 'CAB-002', 10, 0, 'precio_compra'),
            self::lineaProducto(2, 'PRO-002', 6, 0, 'precio_compra'),
            ['orden' => 3, 'tipo' => 'observacion', 'descripcion' => 'Si no hay stock del diferencial, avisar antes de enviar.'],
        ]);
        $compra->update(['total' => $compra->calcularTotales()['total']]);

        // ---------- PEDIDO DE CLIENTE directo (sin presupuesto: id_presupuesto queda NULL) ----------
        $gomez = Cliente::where('nif', '12345678Z')->first();
        $pedido = PedidoCliente::create([
            'anio' => $anio, 'secuencia' => 1, 'numero' => 'PED-0001/' . $anio, 'fecha' => now()->subDay()->toDateString(),
            'estado' => 'pendiente', 'id_cliente' => $gomez->id_cliente,
            'cliente_nombre' => $gomez->nombre, 'cliente_nif' => $gomez->nif, 'cliente_direccion' => $gomez->direccion,
            'cliente_email' => $gomez->email, 'cliente_telefono' => $gomez->telefono,
            'condiciones' => 'Recoge en tienda.', 'id_usuario' => $admin->id_usuario,
        ]);
        $pedido->lineas()->createMany([
            self::lineaProducto(1, 'MEC-001', 20),
            self::lineaProducto(2, 'MEC-002', 20),
            ['orden' => 3, 'tipo' => 'observacion', 'descripcion' => 'Mismo acabado blanco que el pedido anterior.'],
        ]);
        $pedido->update(['total' => $pedido->calcularTotales()['total']]);
    }

    // Línea de tipo producto: copia código, nombre y precio del producto (de venta o de compra).
    // Es "public static" para usarla también desde EjemplosSeeder: DocumentosSeeder::lineaProducto(...)
    public static function lineaProducto(int $orden, string $codigo, int $cantidad, float $descuento = 0, string $precio = 'precio_venta'): array
    {
        $producto = Producto::where('codigo', $codigo)->first();
        return [
            'orden' => $orden, 'tipo' => 'producto', 'id_producto' => $producto->id_producto,
            'codigo' => $producto->codigo, 'descripcion' => $producto->nombre,
            'cantidad' => $cantidad, 'precio_unitario' => $producto->$precio, 'descuento' => $descuento,
        ];
    }
}

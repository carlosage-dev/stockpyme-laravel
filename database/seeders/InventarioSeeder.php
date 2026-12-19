<?php

namespace Database\Seeders;

use App\Models\Categoria;
use App\Models\Cliente;
use App\Models\Movimiento;
use App\Models\Producto;
use App\Models\Proveedor;
use App\Models\Usuario;
use Illuminate\Database\Seeder;

// Categorías, proveedores, productos y clientes de una tienda de material eléctrico
class InventarioSeeder extends Seeder
{
    public function run(): void
    {
        $cableado = Categoria::create(['nombre' => 'Cableado']);
        $iluminacion = Categoria::create(['nombre' => 'Iluminación']);
        $protecciones = Categoria::create(['nombre' => 'Protecciones']);
        $mecanismos = Categoria::create(['nombre' => 'Mecanismos']);

        $centro = Proveedor::create([
            'nombre' => 'Distribuciones Eléctricas Centro S.L.', 'cif' => 'B87654321', 'contacto' => 'Marta Ruiz',
            'email' => 'pedidos@decentro.es', 'telefono' => '910000010', 'direccion' => 'Pol. Ind. Las Arenas, nave 4, Pinto',
        ]);
        $global = Proveedor::create([
            'nombre' => 'Iluminación Global S.A.', 'cif' => 'A11223344', 'contacto' => 'Javier Soto',
            'email' => 'comercial@ilumglobal.es', 'telefono' => '910000020', 'direccion' => 'C/ de la Luz 8, Alcobendas',
        ]);

        // [código, nombre, categoría, proveedor, precio compra, precio venta, stock, stock mínimo]
        $productos = [
            ['CAB-001', 'Cable unipolar 2,5mm rollo 100m', $cableado, $centro, 38.50, 55.00, 12, 5],
            ['CAB-002', 'Cable unipolar 1,5mm rollo 100m', $cableado, $centro, 24.90, 36.00, 3, 5],
            ['ILU-001', 'Bombilla LED E27 10W', $iluminacion, $global, 1.20, 2.95, 140, 50],
            ['ILU-002', 'Panel LED 60x60 40W', $iluminacion, $global, 14.00, 24.50, 8, 10],
            ['PRO-001', 'Interruptor magnetotérmico 2P 16A', $protecciones, $centro, 6.80, 11.90, 25, 10],
            ['PRO-002', 'Diferencial 2P 40A 30mA', $protecciones, $centro, 18.30, 29.90, 4, 6],
            ['MEC-001', 'Enchufe Schuko blanco', $mecanismos, $centro, 2.10, 4.20, 60, 20],
            ['MEC-002', 'Interruptor conmutador blanco', $mecanismos, $centro, 1.90, 3.80, 15, 20],
        ];
        foreach ($productos as $p) {
            Producto::create([
                'codigo' => $p[0], 'nombre' => $p[1],
                'id_categoria' => $p[2]->id_categoria, 'id_proveedor' => $p[3]->id_proveedor,
                'precio_compra' => $p[4], 'precio_venta' => $p[5], 'stock' => $p[6], 'stock_minimo' => $p[7],
            ]);
        }

        Cliente::create(['nombre' => 'Instalaciones Pérez S.L.', 'tipo' => 'empresa', 'nif' => 'B12345678',
                         'email' => 'compras@instperez.es', 'telefono' => '910000001', 'direccion' => 'C/ Mayor 1, Madrid']);
        Cliente::create(['nombre' => 'Electricidad Gómez', 'tipo' => 'empresa', 'nif' => '12345678Z',
                         'email' => 'gomez@correo.es', 'telefono' => '600000002', 'direccion' => 'Av. de la Paz 22, Getafe']);
        Cliente::create(['nombre' => 'Laura Martín', 'tipo' => 'particular', 'nif' => null,
                         'email' => 'laura.martin@correo.es', 'telefono' => '600000003', 'direccion' => 'C/ Alcalá 150, 3ºB, Madrid']);

        // Unos movimientos de los últimos días (solo historial: el stock de arriba ya es el actual)
        $admin = Usuario::where('rol', 'admin')->first();
        $movimientos = [
            ['CAB-001', 'entrada', 10, 'Pedido proveedor', 3],
            ['CAB-001', 'salida', 3, 'Venta mostrador', 2],
            ['PRO-002', 'salida', 2, 'Recuento: faltan 2', 1],
        ];
        foreach ($movimientos as $m) {
            Movimiento::create([
                'id_producto' => Producto::where('codigo', $m[0])->value('id_producto'),
                'tipo' => $m[1], 'cantidad' => $m[2], 'observaciones' => $m[3],
                'fecha' => now()->subDays($m[4]), 'id_usuario' => $admin->id_usuario,
            ]);
        }
    }
}

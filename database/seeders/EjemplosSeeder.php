<?php

namespace Database\Seeders;

use App\Models\Cliente;
use App\Models\Movimiento;
use App\Models\PedidoCliente;
use App\Models\Presupuesto;
use App\Models\Producto;
use App\Models\Usuario;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

// DATOS DE EJEMPLO para que la demo tenga algo que enseñar:
//   - un año de entradas y salidas (para los gráficos de Informes)
//   - presupuestos en todos los estados, pedidos servidos y dos facturas (una cobrada y otra vencida)
// Las fechas salen de HOY, así que siempre cubren el último año.
// NO cambian el stock de los productos: solo añaden historial. Sus movimientos llevan "[Ejemplo]" delante.
// Los tests no los cargan (cuentan con los datos de prueba justos): ver DatabaseSeeder.
// Para cargarlos en una base de datos que ya tienes:  php artisan db:seed --class=EjemplosSeeder
class EjemplosSeeder extends Seeder
{
    // Unidades que salen de cada producto en un mes normal (más o menos)
    const SALIDAS_AL_MES = [
        'ILU-001' => 45, 'MEC-001' => 20, 'MEC-002' => 16, 'PRO-001' => 12,
        'CAB-002' => 7, 'CAB-001' => 6, 'ILU-002' => 5, 'PRO-002' => 4,
    ];

    // Más trabajo en primavera y otoño, menos en agosto (de enero a diciembre)
    const TEMPORADA = [0.8, 0.9, 1.1, 1.2, 1.2, 1.0, 0.8, 0.5, 1.1, 1.3, 1.2, 0.9];

    private Usuario $admin;

    public function run(): void
    {
        if (Movimiento::where('observaciones', 'like', '[Ejemplo]%')->exists()) {
            $this->command->info('Los datos de ejemplo ya estaban cargados: no se añade nada.');
            return;
        }
        $this->admin = Usuario::where('rol', 'admin')->first();

        $this->movimientos();
        $this->ventas();
    }

    // ===================== UN AÑO DE MOVIMIENTOS =====================
    // Cada mes y cada producto: una reposición del proveedor y tres salidas en días al azar
    private function movimientos(): void
    {
        mt_srand(2026);         // siempre la misma "semilla": los números al azar salen iguales cada vez
        $ahora = now();

        for ($mesesAtras = 11; $mesesAtras >= 0; $mesesAtras--) {
            $mes = today()->startOfMonth()->subMonths($mesesAtras);

            foreach (self::SALIDAS_AL_MES as $codigo => $normal) {
                $producto = Producto::where('codigo', $codigo)->first();
                if (!$producto) {
                    continue;       // si has borrado o cambiado ese producto, no se le añade nada
                }
                $total = (int) round($normal * self::TEMPORADA[$mes->month - 1]);

                // Reposición: un poco más de lo que se vende, en los primeros días del mes
                $fecha = $mes->copy()->addDays(mt_rand(0, 4))->setTime(9, 0);
                $this->movimiento($producto, 'entrada', (int) round($total * 1.1), $fecha, '[Ejemplo] Reposición del proveedor');

                // Lo vendido, repartido en tres salidas
                for ($i = 0; $i < 3; $i++) {
                    $cantidad = max(1, (int) round($total / 3) + mt_rand(-2, 2));
                    $fecha = $mes->copy()->addDays(mt_rand(0, 27))->setTime(mt_rand(8, 19), mt_rand(0, 59));
                    $texto = '[Ejemplo] Venta mostrador';
                    if (mt_rand(0, 1) == 1) {
                        $texto = '[Ejemplo] Pedido de cliente';
                    }
                    $this->movimiento($producto, 'salida', $cantidad, $fecha, $texto);
                }
            }
        }
    }

    // Guarda un movimiento SIN tocar el stock (por eso no usa Movimiento::registrar). Los del futuro no se guardan.
    private function movimiento(Producto $producto, string $tipo, int $cantidad, Carbon $fecha, string $texto, array $extra = []): void
    {
        if ($fecha->gt(now())) {
            return;
        }
        $datos = [
            'id_producto' => $producto->id_producto, 'tipo' => $tipo, 'cantidad' => $cantidad,
            'fecha' => $fecha, 'observaciones' => $texto, 'id_usuario' => $this->admin->id_usuario,
        ];
        foreach ($extra as $campo => $valor) {
            $datos[$campo] = $valor;
        }
        Movimiento::create($datos);
    }

    // ===================== PRESUPUESTOS, PEDIDOS Y FACTURAS =====================
    private function ventas(): void
    {
        $perez = Cliente::where('nif', 'B12345678')->first();
        $gomez = Cliente::where('nif', '12345678Z')->first();
        $laura = Cliente::where('nombre', 'Laura Martín')->first();
        if (!$perez || !$gomez || !$laura) {
            $this->command->info('No están los clientes de prueba: no se añaden presupuestos, pedidos ni facturas de ejemplo.');
            return;
        }

        // Pérez: presupuesto aceptado -> pedido servido -> factura COBRADA
        $presupuesto = $this->presupuesto($perez, 65, 'aceptado', [['ILU-002', 6], ['ILU-001', 30]]);
        $pedido = $this->pedidoServido($perez, 62, [['ILU-002', 6], ['ILU-001', 30]], $presupuesto);
        $factura = $pedido->facturar($this->datosFactura($pedido, 60, 30), $this->admin->id_usuario);
        $factura->cobrar(today()->subDays(35)->toDateString());

        // Gómez: un presupuesto rechazado y otro aceptado -> pedido servido -> factura VENCIDA (sin cobrar)
        $this->presupuesto($gomez, 50, 'rechazado', [['CAB-001', 5]]);
        $presupuesto = $this->presupuesto($gomez, 45, 'aceptado', [['PRO-001', 8], ['MEC-001', 15]]);
        $pedido = $this->pedidoServido($gomez, 42, [['PRO-001', 8], ['MEC-001', 15]], $presupuesto);
        $pedido->facturar($this->datosFactura($pedido, 40, 30), $this->admin->id_usuario);

        // Laura (particular, sin NIF): presupuesto enviado sin contestar y un pedido servido SIN factura.
        // Así se puede probar "Crear factura": como no tiene NIF, el formulario lo pide.
        $this->presupuesto($laura, 5, 'enviado', [['ILU-001', 10]]);
        $this->pedidoServido($laura, 3, [['MEC-002', 4], ['MEC-001', 4]]);
    }

    // $lineas = [[código, cantidad], ...]
    private function presupuesto(Cliente $cliente, int $diasAtras, string $estado, array $lineas): Presupuesto
    {
        $fecha = today()->subDays($diasAtras);
        [$secuencia, $numero] = Presupuesto::siguienteNumero($fecha->year);
        $presupuesto = Presupuesto::create([
            'anio' => $fecha->year, 'secuencia' => $secuencia, 'numero' => $numero, 'fecha' => $fecha,
            'estado' => $estado, 'id_cliente' => $cliente->id_cliente,
            'cliente_nombre' => $cliente->nombre, 'cliente_nif' => $cliente->nif, 'cliente_direccion' => $cliente->direccion,
            'cliente_email' => $cliente->email, 'cliente_telefono' => $cliente->telefono,
            'id_usuario' => $this->admin->id_usuario,
        ]);
        $orden = 1;
        foreach ($lineas as $linea) {
            $presupuesto->lineas()->create(DocumentosSeeder::lineaProducto($orden, $linea[0], $linea[1]));
            $orden++;
        }
        $presupuesto->update(['total' => $presupuesto->calcularTotales()['total']]);
        return $presupuesto;
    }

    // Pedido ya SERVIDO entero: cada línea con todo servido y su salida en movimientos (sin tocar el stock)
    private function pedidoServido(Cliente $cliente, int $diasAtras, array $lineas, ?Presupuesto $presupuesto = null): PedidoCliente
    {
        $fecha = today()->subDays($diasAtras);
        [$secuencia, $numero] = PedidoCliente::siguienteNumero($fecha->year);
        $pedido = PedidoCliente::create([
            'anio' => $fecha->year, 'secuencia' => $secuencia, 'numero' => $numero, 'fecha' => $fecha,
            'estado' => 'servido', 'id_presupuesto' => $presupuesto?->id_presupuesto, 'id_cliente' => $cliente->id_cliente,
            'cliente_nombre' => $cliente->nombre, 'cliente_nif' => $cliente->nif, 'cliente_direccion' => $cliente->direccion,
            'cliente_email' => $cliente->email, 'cliente_telefono' => $cliente->telefono,
            'id_usuario' => $this->admin->id_usuario,
        ]);
        $orden = 1;
        foreach ($lineas as $linea) {
            $datos = DocumentosSeeder::lineaProducto($orden, $linea[0], $linea[1]);
            $datos['cantidad_servida'] = $linea[1];
            $pedido->lineas()->create($datos);

            $producto = Producto::find($datos['id_producto']);
            $this->movimiento($producto, 'salida', $linea[1], $fecha->copy()->setTime(10, 30),
                              "[Ejemplo] Entrega {$numero}", ['id_pedido_cliente' => $pedido->id_pedido_cliente]);
            $orden++;
        }
        $pedido->update(['total' => $pedido->calcularTotales()['total']]);
        return $pedido;
    }

    // Datos para facturar(): fecha de hace X días y vencimiento N días después, por transferencia
    private function datosFactura(PedidoCliente $pedido, int $diasAtras, int $diasParaPagar): array
    {
        $fecha = today()->subDays($diasAtras);
        return [
            'fecha' => $fecha->toDateString(),
            'vencimiento' => $fecha->copy()->addDays($diasParaPagar)->toDateString(),
            'forma_pago' => 'transferencia',
            'cliente_nif' => $pedido->cliente_nif,
            'cliente_direccion' => $pedido->cliente_direccion,
        ];
    }
}

<?php

namespace Tests\Feature;

use App\Models\Movimiento;
use App\Models\Producto;
use App\Models\Usuario;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MovimientosTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        // Lo prueba un empleado: también puede registrar entradas y salidas
        $this->actingAs(Usuario::where('rol', 'empleado')->first());
    }

    private function stockDe(string $codigo): int
    {
        return Producto::where('codigo', $codigo)->value('stock');
    }

    public function test_una_entrada_suma_stock_y_queda_apuntada(): void
    {
        // Así llega el producto cuando se elige una sugerencia de la lista
        $this->post('/movimientos', [
            'producto' => 'CAB-001 | Cable unipolar 2,5mm rollo 100m (stock: 12)',
            'tipo' => 'entrada', 'cantidad' => '5', 'observaciones' => 'Pedido proveedor',
        ])->assertRedirect('/movimientos');

        $this->assertSame(17, $this->stockDe('CAB-001'));
        $this->assertDatabaseHas('movimientos', ['tipo' => 'entrada', 'cantidad' => 5, 'observaciones' => 'Pedido proveedor']);
    }

    public function test_una_salida_resta_stock(): void
    {
        $this->post('/movimientos', ['producto' => 'CAB-001', 'tipo' => 'salida', 'cantidad' => '2']);

        $this->assertSame(10, $this->stockDe('CAB-001'));
    }

    public function test_no_deja_sacar_mas_de_lo_que_hay(): void
    {
        $antes = Movimiento::count();

        $this->post('/movimientos', ['producto' => 'CAB-002', 'tipo' => 'salida', 'cantidad' => '4'])
            ->assertSessionHasErrors('cantidad');

        $this->assertSame(3, $this->stockDe('CAB-002'));     // no ha cambiado
        $this->assertSame($antes, Movimiento::count());      // y no se ha apuntado nada
    }

    public function test_valida_el_producto_y_la_cantidad(): void
    {
        $this->post('/movimientos', ['producto' => 'NO-EXISTE', 'tipo' => 'entrada', 'cantidad' => '1'])
            ->assertSessionHasErrors('producto');
        $this->post('/movimientos', ['producto' => 'CAB-001', 'tipo' => 'entrada', 'cantidad' => '0'])
            ->assertSessionHasErrors('cantidad');
        $this->post('/movimientos', ['producto' => 'CAB-001', 'tipo' => 'regalo', 'cantidad' => '1'])
            ->assertSessionHasErrors('tipo');

        $this->assertSame(12, $this->stockDe('CAB-001'));
    }

    public function test_el_historial_se_filtra_por_producto_y_fechas(): void
    {
        // Sin filtros salen los 3 movimientos de prueba
        $this->get('/movimientos')->assertOk()->assertSee('Recuento: faltan 2')->assertSee('Venta mostrador');

        // Solo los de CAB-001
        $this->get('/movimientos?buscar=CAB-001')->assertSee('Venta mostrador')->assertDontSee('Recuento: faltan 2');

        // Solo los de hoy en adelante: no hay ninguno
        $hoy = now()->format('Y-m-d');
        $this->get("/movimientos?desde=$hoy")->assertSee('No hay movimientos con esos filtros');
    }

    public function test_avisa_si_las_fechas_del_filtro_no_valen(): void
    {
        $this->get('/movimientos?desde=2026-12-31&hasta=2026-01-01')
            ->assertSee('no puede ser posterior');
        $this->get('/movimientos?desde=ayer')
            ->assertSee('no es una fecha válida');
    }
}

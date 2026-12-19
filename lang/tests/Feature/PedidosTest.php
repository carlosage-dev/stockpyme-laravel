<?php

namespace Tests\Feature;

use App\Models\Movimiento;
use App\Models\PedidoCliente;
use App\Models\Producto;
use App\Models\Usuario;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PedidosTest extends TestCase
{
    use RefreshDatabase;

    private PedidoCliente $pedido;      // PED-0001: 20 enchufes (hay 60) y 20 conmutadores (solo hay 15)

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(Usuario::where('rol', 'empleado')->first());
        $this->pedido = PedidoCliente::first();
    }

    private function stockDe(string $codigo): int
    {
        return Producto::where('codigo', $codigo)->value('stock');
    }

    // id de la línea del pedido con ese producto
    private function linea(string $codigo): int
    {
        return $this->pedido->lineas()->where('codigo', $codigo)->value('id_linea');
    }

    public function test_crea_un_pedido_directo(): void
    {
        $datos = ['fecha' => today()->format('Y-m-d'), 'cliente_nombre' => 'Laura Martín', 'cliente_tipo' => 'particular'];
        $this->post('/pedidos', $datos + ['accion' => 'anadir_producto', 'producto' => 'ILU-002', 'cantidad_producto' => '2'])
            ->assertRedirect('/pedidos/create#lineas');
        $this->post('/pedidos', $datos + ['accion' => 'guardar'])->assertSessionHasNoErrors();

        $pedido = PedidoCliente::where('numero', 'PED-0002/' . now()->year)->first();
        $this->assertSame('pendiente', $pedido->estado);
        $this->assertNull($pedido->id_presupuesto);                 // directo
        $this->assertSame('59.29', $pedido->total);                 // 2 x 24,50 = 49 + 21 % de IVA
        $this->assertSame(8, $this->stockDe('ILU-002'));            // hacer el pedido no toca el stock
    }

    public function test_servir_propone_lo_que_falta_o_el_stock_que_hay(): void
    {
        $this->get("/pedidos/{$this->pedido->id_pedido_cliente}/servir")->assertOk()
            ->assertSee('No hay stock para servirlo todo')
            ->assertSee('value="20"', false)        // enchufes: faltan 20 y hay 60
            ->assertSee('value="15"', false);       // conmutadores: faltan 20 pero solo hay 15
    }

    public function test_servir_en_dos_veces(): void
    {
        $url = "/pedidos/{$this->pedido->id_pedido_cliente}";

        // 1ª entrega: todos los enchufes y los 15 conmutadores que hay
        $this->post("$url/servir", ['sale' => [$this->linea('MEC-001') => '20', $this->linea('MEC-002') => '15'], 'albaran' => 'ALB-7'])
            ->assertRedirect($url);

        $this->assertSame('parcial', $this->pedido->fresh()->estado);
        $this->assertSame(40, $this->stockDe('MEC-001'));
        $this->assertSame(0, $this->stockDe('MEC-002'));
        $this->assertSame(2, Movimiento::where('id_pedido_cliente', $this->pedido->id_pedido_cliente)->count());
        $this->assertDatabaseHas('movimientos', ['tipo' => 'salida', 'cantidad' => 15,
                                                 'observaciones' => "Entrega {$this->pedido->numero} · Albarán ALB-7"]);
        $this->get($url)->assertOk()->assertSee('faltan 5 unidades por entregar')->assertSee('Entregas');

        // Ya no se puede editar ni borrar (ha salido mercancía)
        $this->get("$url/edit")->assertRedirect($url);
        $this->delete($url);
        $this->assertNotNull($this->pedido->fresh());

        // Llega mercancía y se sirve el resto
        Producto::where('codigo', 'MEC-002')->update(['stock' => 10]);
        $this->post("$url/servir", ['sale' => [$this->linea('MEC-002') => '5']]);
        $this->assertSame('servido', $this->pedido->fresh()->estado);
        $this->assertSame(5, $this->stockDe('MEC-002'));

        // Servido: ya no hay nada que servir
        $this->get("$url/servir")->assertRedirect($url);
    }

    public function test_no_deja_sacar_mas_de_lo_que_hay_ni_de_lo_que_falta(): void
    {
        $url = "/pedidos/{$this->pedido->id_pedido_cliente}";

        $this->post("$url/servir", ['sale' => [$this->linea('MEC-002') => '16']])
            ->assertSessionHasErrors();
        $this->post("$url/servir", ['sale' => [$this->linea('MEC-001') => '21']])
            ->assertSessionHasErrors();
        $this->post("$url/servir", ['sale' => [$this->linea('MEC-001') => 'dos']])
            ->assertSessionHasErrors();
        $this->post("$url/servir", ['sale' => [$this->linea('MEC-001') => '0']])
            ->assertSessionHasErrors();

        $this->assertSame('pendiente', $this->pedido->fresh()->estado);
        $this->assertSame(60, $this->stockDe('MEC-001'));
        $this->assertSame(0, Movimiento::where('id_pedido_cliente', $this->pedido->id_pedido_cliente)->count());
    }

    public function test_cancelar_un_pedido_pendiente(): void
    {
        $url = "/pedidos/{$this->pedido->id_pedido_cliente}";

        $this->get("$url/cancelar")->assertOk()->assertSee('¿Cancelar el pedido?');
        $this->post("$url/cancelar")->assertRedirect($url);

        $this->assertSame('cancelado', $this->pedido->fresh()->estado);
        $this->assertSame(60, $this->stockDe('MEC-001'));
        $this->get("$url/servir")->assertRedirect($url);           // cancelado: no se sirve
    }

    public function test_listado_detalle_y_pdf(): void
    {
        $this->get('/pedidos')->assertOk()->assertSee($this->pedido->numero)->assertSee('Directo')
            ->assertSee('Pendientes <span class="contador">1</span>', false);
        $this->get('/pedidos?estado=servido')->assertOk()->assertDontSee($this->pedido->numero);
        $this->get("/pedidos/{$this->pedido->id_pedido_cliente}")->assertOk()->assertSee('Pedido directo');

        $pdf = $this->get("/pedidos/{$this->pedido->id_pedido_cliente}/pdf");
        $pdf->assertOk()->assertHeader('Content-Type', 'application/pdf');
    }
}

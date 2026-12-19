<?php

namespace Tests\Feature;

use App\Models\Movimiento;
use App\Models\PedidoProveedor;
use App\Models\Producto;
use App\Models\Proveedor;
use App\Models\Usuario;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ComprasTest extends TestCase
{
    use RefreshDatabase;

    private PedidoProveedor $pedido;      // PC-0001 a Centro, enviado: 10 CAB-002 y 6 PRO-002

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(Usuario::where('rol', 'admin')->first());
        $this->pedido = PedidoProveedor::first();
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

    private function idProveedor(string $cif): int
    {
        return Proveedor::where('cif', $cif)->value('id_proveedor');
    }

    public function test_crea_un_pedido_con_el_editor_a_precio_de_compra(): void
    {
        $global = $this->idProveedor('A11223344');
        $fecha = ['fecha' => today()->format('Y-m-d')];

        $this->post('/compras', $fecha + ['accion' => 'elegir_proveedor', 'buscar_proveedor' => "#$global | Iluminación Global S.A. (A11223344)"])
            ->assertRedirect('/compras/create#proveedor');
        $this->post('/compras', $fecha + ['accion' => 'anadir_producto', 'producto' => 'ILU-002', 'cantidad_producto' => '5'])
            ->assertRedirect('/compras/create#lineas');
        // En las compras no hay líneas libres
        $this->post('/compras', $fecha + ['accion' => 'anadir_libre', 'libre_descripcion' => 'Portes'])
            ->assertSessionHasErrors();
        $this->get('/compras/create')->assertOk()->assertSee('Iluminación Global')->assertDontSee('Añadir línea libre');

        $this->post('/compras', $fecha + ['accion' => 'guardar'])->assertSessionHasNoErrors();

        $pedido = PedidoProveedor::where('numero', 'PC-0002/' . now()->year)->first();
        $this->assertSame('borrador', $pedido->estado);
        $this->assertSame($global, $pedido->id_proveedor);
        $this->assertSame('84.70', $pedido->total);                  // 5 x 14,00 (compra) = 70 + 21 % de IVA
        $this->assertSame(8, $this->stockDe('ILU-002'));             // hacer el pedido no toca el stock
    }

    public function test_sin_proveedor_no_se_guarda(): void
    {
        $this->post('/compras', ['accion' => 'anadir_producto', 'producto' => 'ILU-002', 'cantidad_producto' => '1']);
        $this->post('/compras', ['accion' => 'guardar', 'fecha' => today()->format('Y-m-d')])
            ->assertSessionHasErrors();
        $this->assertSame(1, PedidoProveedor::count());
    }

    public function test_pedir_lo_que_esta_bajo_minimo(): void
    {
        // Centro: CAB-002 ya está pedido (PC-0001), PRO-002: 6x2 - 4 - 6 pedidos = 2, MEC-002: 20x2 - 15 = 25
        $this->get('/compras/create?bajo_minimo=' . $this->idProveedor('B87654321'))->assertRedirect('/compras/create');
        $borrador = session('borrador_compra');
        $this->assertCount(2, $borrador['lineas']);
        // (van por orden de código)
        $this->assertSame(['MEC-002', '25'], [$borrador['lineas'][0]['codigo'], $borrador['lineas'][0]['cantidad']]);
        $this->assertSame(['PRO-002', '2'], [$borrador['lineas'][1]['codigo'], $borrador['lineas'][1]['cantidad']]);
        $this->assertSame('18.30', $borrador['lineas'][1]['precio_unitario']);    // precio de compra

        // Con un pedido a medias no lo pisa
        $this->get('/compras/create?bajo_minimo=' . $this->idProveedor('A11223344'))
            ->assertRedirect('/compras/create')->assertSessionHasErrors();

        // El aviso de Productos tiene un botón por proveedor
        $this->get('/productos')->assertOk()
            ->assertSee('Pedir a Distribuciones Eléctricas Centro S.L. (3)')
            ->assertSee('Pedir a Iluminación Global S.A. (1)');
    }

    public function test_borrador_enviar_y_ya_no_se_edita(): void
    {
        $this->get('/compras/create?bajo_minimo=' . $this->idProveedor('A11223344'));
        $this->post('/compras', ['accion' => 'guardar', 'fecha' => today()->format('Y-m-d')]);
        $pedido = PedidoProveedor::where('estado', 'borrador')->first();
        $url = "/compras/{$pedido->id_pedido_proveedor}";

        $this->get("$url/recibir")->assertRedirect($url);           // un borrador no se recibe
        $this->get("$url/edit?cargar=1")->assertRedirect("$url/edit");

        $this->post("$url/enviar")->assertRedirect($url);
        $this->assertSame('enviado', $pedido->fresh()->estado);
        $this->get("$url/edit")->assertRedirect($url);
        $this->delete($url);
        $this->assertNotNull($pedido->fresh());                    // enviado: no se borra
    }

    public function test_recibir_en_dos_veces(): void
    {
        $url = "/compras/{$this->pedido->id_pedido_proveedor}";
        $this->get("$url/recibir")->assertOk()->assertSee('value="10"', false)->assertSee('value="6"', false);

        // 1ª recepción: todo el cable y 2 diferenciales
        $this->post("$url/recibir", ['llega' => [$this->linea('CAB-002') => '10', $this->linea('PRO-002') => '2'], 'albaran' => 'A-1'])
            ->assertRedirect($url);
        $this->assertSame('parcial', $this->pedido->fresh()->estado);
        $this->assertSame(13, $this->stockDe('CAB-002'));
        $this->assertSame(6, $this->stockDe('PRO-002'));
        $this->assertDatabaseHas('movimientos', ['tipo' => 'entrada', 'cantidad' => 10,
                                                 'id_pedido_proveedor' => $this->pedido->id_pedido_proveedor,
                                                 'observaciones' => "Recepción {$this->pedido->numero} · Albarán A-1"]);
        $this->get($url)->assertOk()->assertSee('faltan 4 unidades por llegar')->assertSee('Recepciones');

        // 2ª recepción: solo queda la línea de los diferenciales
        $this->post("$url/recibir", ['llega' => [$this->linea('PRO-002') => '4']])->assertRedirect($url);
        $this->assertSame('recibido', $this->pedido->fresh()->estado);
        $this->assertSame(10, $this->stockDe('PRO-002'));
        $this->assertSame(3, Movimiento::where('id_pedido_proveedor', $this->pedido->id_pedido_proveedor)->count());
        $this->get("$url/recibir")->assertRedirect($url);           // ya no espera nada
    }

    public function test_no_deja_recibir_mas_de_lo_que_falta_ni_nada(): void
    {
        $url = "/compras/{$this->pedido->id_pedido_proveedor}";
        $this->post("$url/recibir", ['llega' => [$this->linea('CAB-002') => '11', $this->linea('PRO-002') => 'x']])
            ->assertSessionHasErrors();
        $this->post("$url/recibir", ['llega' => [$this->linea('CAB-002') => '0', $this->linea('PRO-002') => '']])
            ->assertSessionHasErrors();
        $this->assertSame('enviado', $this->pedido->fresh()->estado);
        $this->assertSame(3, $this->stockDe('CAB-002'));
    }

    public function test_cancelar_un_enviado_y_cerrar_uno_recibido_en_parte(): void
    {
        $url = "/compras/{$this->pedido->id_pedido_proveedor}";
        $this->get("$url/cerrar")->assertRedirect($url);           // enviado: no se cierra, se cancela
        $this->get("$url/cancelar")->assertOk()->assertSee('¿Cancelar el pedido?');

        // Llega una parte: ya no se puede cancelar, pero sí cerrar con faltas
        $this->post("$url/recibir", ['llega' => [$this->linea('CAB-002') => '5']]);
        $this->post("$url/cancelar")->assertRedirect($url);
        $this->assertSame('parcial', $this->pedido->fresh()->estado);

        $this->get("$url/cerrar")->assertOk()->assertSee('5 uds.')->assertSee('6 uds.');
        $this->post("$url/cerrar")->assertRedirect($url);
        $this->assertSame('cerrado', $this->pedido->fresh()->estado);
        $this->assertSame(8, $this->stockDe('CAB-002'));            // lo recibido se queda en el stock
    }

    public function test_listado_detalle_y_pdf(): void
    {
        $this->get('/compras?estado=enviado')->assertOk()->assertSee($this->pedido->numero);
        $this->get('/compras?estado=borrador')->assertOk()->assertDontSee($this->pedido->numero);
        $this->get('/compras?buscar=Centro')->assertOk()->assertSee($this->pedido->numero);

        $this->get("/compras/{$this->pedido->id_pedido_proveedor}")->assertOk()
            ->assertSee('Registrar recepción')->assertSee('Cancelar pedido');

        $pdf = $this->get("/compras/{$this->pedido->id_pedido_proveedor}/pdf");
        $pdf->assertOk()->assertHeader('Content-Type', 'application/pdf');
    }
}

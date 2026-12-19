<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Factura;
use App\Models\PedidoCliente;
use App\Models\Usuario;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FacturasTest extends TestCase
{
    use RefreshDatabase;

    private PedidoCliente $pedido;      // PED-0001 de Electricidad Gómez (tiene NIF y dirección)

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(Usuario::where('rol', 'empleado')->first());     // el empleado también factura
        $this->pedido = PedidoCliente::first();
    }

    // Para estos tests basta con poner el pedido como servido (servir ya se prueba en PedidosTest)
    private function servirPedido(): void
    {
        $this->pedido->update(['estado' => 'servido']);
    }

    private function crearFactura(): Factura
    {
        $this->servirPedido();
        $this->post("/pedidos/{$this->pedido->id_pedido_cliente}/facturar", [
            'vencimiento' => today()->addDays(30)->format('Y-m-d'), 'forma_pago' => 'transferencia',
        ]);
        return Factura::first();
    }

    public function test_no_se_factura_un_pedido_sin_servir(): void
    {
        $url = "/pedidos/{$this->pedido->id_pedido_cliente}";
        $this->get("$url/facturar")->assertRedirect($url)->assertSessionHasErrors();
        $this->post("$url/facturar", ['vencimiento' => today()->addDays(30)->format('Y-m-d'), 'forma_pago' => 'tarjeta'])
            ->assertRedirect($url);
        $this->assertSame(0, Factura::count());
        $this->get($url)->assertDontSee('Crear factura');
    }

    public function test_crea_la_factura_de_un_pedido_servido(): void
    {
        $this->servirPedido();
        $url = "/pedidos/{$this->pedido->id_pedido_cliente}";
        $this->get($url)->assertSee('Crear factura');
        $this->get("$url/facturar")->assertOk()
            ->assertSee('Facturar el pedido')
            ->assertSee('value="' . today()->addDays(30)->format('Y-m-d') . '"', false)    // vence a 30 días
            ->assertDontSee('name="cliente_nif"', false);                                  // el NIF ya lo tiene

        $respuesta = $this->post("$url/facturar", ['vencimiento' => today()->addDays(30)->format('Y-m-d'), 'forma_pago' => 'transferencia']);

        $factura = Factura::first();
        $respuesta->assertRedirect("/facturas/{$factura->id_factura}");
        $this->assertSame('FAC-0001/' . now()->year, $factura->numero);
        $this->assertSame('pendiente', $factura->estado);
        $this->assertSame($this->pedido->total, $factura->total);
        $this->assertSame('12345678Z', $factura->cliente_nif);
        $this->assertSame($this->pedido->lineas()->count(), $factura->lineas()->count());

        $this->get("/facturas/{$factura->id_factura}")->assertOk()
            ->assertSee('Pendiente de cobro: vence el')
            ->assertSee('Sale del pedido')
            ->assertSee('Transferencia bancaria');
        $this->get($url)->assertSee('Ver factura')->assertSee($factura->numero);

        // Un pedido = una factura: volver a facturar lleva a la que ya existe
        $this->get("$url/facturar")->assertRedirect("/facturas/{$factura->id_factura}");
        $this->post("$url/facturar", ['vencimiento' => today()->addDays(10)->format('Y-m-d'), 'forma_pago' => 'tarjeta'])
            ->assertRedirect("/facturas/{$factura->id_factura}");
        $this->assertSame(1, Factura::count());
    }

    public function test_pide_nif_y_direccion_si_el_pedido_no_los_tiene(): void
    {
        $this->servirPedido();
        $this->pedido->update(['cliente_nif' => null, 'cliente_direccion' => null]);
        $url = "/pedidos/{$this->pedido->id_pedido_cliente}/facturar";
        $datos = ['vencimiento' => today()->addDays(30)->format('Y-m-d'), 'forma_pago' => 'efectivo'];

        $this->get($url)->assertSee('name="cliente_nif"', false)->assertSee('name="cliente_direccion"', false);
        $this->post($url, $datos)->assertSessionHasErrors(['cliente_nif', 'cliente_direccion']);
        $this->post($url, $datos + ['cliente_nif' => '12345678A', 'cliente_direccion' => 'C/ Sol 3'])
            ->assertSessionHasErrors('cliente_nif');                     // la letra no es la buena
        $this->assertSame(0, Factura::count());

        $this->post($url, $datos + ['cliente_nif' => '12345678z', 'cliente_direccion' => 'C/ Sol 3'])->assertSessionHasNoErrors();
        $factura = Factura::first();
        $this->assertSame('12345678Z', $factura->cliente_nif);           // limpio y en mayúsculas
        $this->assertSame('C/ Sol 3', $factura->cliente_direccion);
        $this->assertNull($this->pedido->fresh()->cliente_nif);          // se guarda solo en la factura
    }

    public function test_valida_el_vencimiento_y_la_forma_de_pago(): void
    {
        $this->servirPedido();
        $url = "/pedidos/{$this->pedido->id_pedido_cliente}/facturar";

        $this->post($url, ['vencimiento' => today()->subDay()->format('Y-m-d'), 'forma_pago' => 'tarjeta'])
            ->assertSessionHasErrors('vencimiento');                     // no puede vencer antes de hoy
        $this->post($url, ['vencimiento' => today()->addYears(2)->format('Y-m-d'), 'forma_pago' => 'tarjeta'])
            ->assertSessionHasErrors('vencimiento');                     // ni dentro de dos años
        $this->post($url, ['vencimiento' => today()->addDays(30)->format('Y-m-d'), 'forma_pago' => 'bitcoin'])
            ->assertSessionHasErrors('forma_pago');
        $this->assertSame(0, Factura::count());
    }

    public function test_cobrar_y_deshacer_el_cobro(): void
    {
        $factura = $this->crearFactura();
        $url = "/facturas/{$factura->id_factura}";

        // La fecha del cobro no puede ser anterior a la factura ni del futuro
        $this->post("$url/cobro", ['accion' => 'cobrar', 'fecha_cobro' => today()->subDay()->format('Y-m-d')])
            ->assertSessionHasErrors('fecha_cobro');
        $this->post("$url/cobro", ['accion' => 'cobrar', 'fecha_cobro' => today()->addDay()->format('Y-m-d')])
            ->assertSessionHasErrors('fecha_cobro');

        $this->post("$url/cobro", ['accion' => 'cobrar', 'fecha_cobro' => today()->format('Y-m-d')])->assertRedirect($url);
        $this->assertSame('cobrada', $factura->fresh()->estado);
        $this->get($url)->assertSee('Cobrada el ' . today()->format('d/m/Y'))->assertSee('Deshacer cobro');

        // Cobrarla otra vez no hace nada
        $this->post("$url/cobro", ['accion' => 'cobrar', 'fecha_cobro' => today()->format('Y-m-d')])->assertSessionHasErrors();

        $this->post("$url/cobro", ['accion' => 'pendiente'])->assertRedirect($url);
        $this->assertSame('pendiente', $factura->fresh()->estado);
        $this->assertNull($factura->fresh()->fecha_cobro);
    }

    public function test_listado_con_vencidas_y_busqueda(): void
    {
        $factura = $this->crearFactura();
        // La echamos atrás en el tiempo: hecha hace 40 días, vencida hace 10
        $factura->update(['fecha' => today()->subDays(40), 'vencimiento' => today()->subDays(10)]);

        $this->get('/facturas')->assertOk()->assertSee($factura->numero)->assertSee('hace 10 días');
        $this->get('/facturas?estado=vencida')->assertSee($factura->numero);
        $this->get('/facturas?estado=pendiente')->assertDontSee($factura->numero);
        $this->get('/facturas?buscar=' . urlencode($this->pedido->numero))->assertSee($factura->numero);   // por el pedido
        $this->get('/facturas?buscar=nadie')->assertSee('No hay facturas que coincidan');
        $this->get("/facturas/{$factura->id_factura}")->assertSee('Vencida: tenía que estar pagada');
    }

    public function test_pdf_de_la_factura_con_desglose_e_iban(): void
    {
        $factura = $this->crearFactura();
        $this->get("/facturas/{$factura->id_factura}/pdf?descargar=1")
            ->assertDownload(str_replace('/', '-', $factura->numero) . '.pdf');

        // Lo que lleva el PDF: se comprueba en el HTML de la plantilla
        $html = view('pdf.documento', [
            'tipo' => 'factura', 'doc' => $factura, 'totales' => $factura->calcularTotales(), 'logo' => '',
        ])->render();
        $this->assertStringContainsString('FACTURA', $html);
        $this->assertStringContainsString('Tipo de IVA', $html);
        $this->assertStringContainsString('IBAN: ' . config('empresa.iban'), $html);
        $this->assertStringContainsString('Concepto: ' . $factura->numero, $html);
        $this->assertStringContainsString($this->pedido->numero, $html);               // "Su pedido"
    }

    public function test_la_ficha_del_cliente_enseña_sus_facturas(): void
    {
        $factura = $this->crearFactura();
        $gomez = Cliente::where('nif', '12345678Z')->first();
        $this->get("/clientes/{$gomez->id_cliente}")->assertOk()
            ->assertSee($factura->numero)
            ->assertSee('Pendiente de cobro: ' . euros($factura->total));
    }
}

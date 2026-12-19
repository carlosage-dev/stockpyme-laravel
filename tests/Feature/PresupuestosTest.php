<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\PedidoCliente;
use App\Models\Presupuesto;
use App\Models\Usuario;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PresupuestosTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(Usuario::where('rol', 'empleado')->first());
    }

    // Lo que manda el formulario del editor al pulsar un botón (los campos de cabecera van siempre)
    private function boton(string $accion, array $campos = [], string $url = '/presupuestos', string $metodo = 'post')
    {
        $datos = ['accion' => $accion, 'fecha' => today()->format('Y-m-d'), 'validez_dias' => '30',
                  'cliente_nombre' => 'Bar La Esquina', 'cliente_tipo' => 'particular'] + $campos;
        return $this->$metodo($url, $campos + $datos);
    }

    public function test_el_listado_y_el_detalle_se_ven(): void
    {
        $presupuesto = Presupuesto::first();

        $this->get('/presupuestos')->assertOk()->assertSee($presupuesto->numero)->assertSee('Instalaciones Pérez S.L.')
            ->assertSee('Borrador <span class="contador">1</span>', false);
        $this->get("/presupuestos/{$presupuesto->id_presupuesto}")->assertOk()
            ->assertSee('Cuadro eléctrico de la planta baja:')
            ->assertSee('Cambiar estado a:');
    }

    public function test_crea_un_presupuesto_con_productos_lineas_libres_y_observaciones(): void
    {
        // Se van añadiendo líneas: cada botón guarda en el borrador de la sesión y vuelve al editor
        $this->boton('anadir_producto', ['producto' => 'ILU-001 | Bombilla LED E27 10W (stock: 140)', 'cantidad_producto' => '10'])
            ->assertRedirect('/presupuestos/create#lineas');
        $this->boton('anadir_libre', ['libre_descripcion' => 'Mano de obra', 'libre_cantidad' => '2', 'libre_precio' => '30']);
        $this->boton('anadir_observacion', ['observacion' => 'Material para la terraza']);
        // "Intro" en el campo de producto = añadir producto
        $this->boton('intro', ['producto' => 'MEC-001', 'cantidad_producto' => '1']);

        $borrador = session('borrador_presupuesto');
        $this->assertCount(4, $borrador['lineas']);
        $this->assertSame('2.95', $borrador['lineas'][0]['precio_unitario']);    // el precio de venta del producto

        // Subir la observación al principio y quitar el enchufe
        $this->boton('subir-2');
        $this->boton('subir-1');
        $this->boton('quitar-3');
        $this->assertSame(['observacion', 'producto', 'libre'], array_column(session('borrador_presupuesto')['lineas'], 'tipo'));

        // El editor enseña lo que hay en el borrador
        $this->get('/presupuestos/create')->assertOk()->assertSee('Material para la terraza');

        // Guardar: le pone el número siguiente (el seeder ya tiene el PTTO-0001)
        $anio = now()->year;
        $this->boton('guardar', ['descuento' => [1 => '10']])->assertSessionHasNoErrors();

        $presupuesto = Presupuesto::where('numero', "PTTO-0002/$anio")->first();
        $this->assertNotNull($presupuesto);
        $this->assertSame('borrador', $presupuesto->estado);
        $this->assertNull($presupuesto->id_cliente);                                // cliente no registrado
        // 10 x 2,95 con 10 % de dto = 26,55 + 2 x 30 = 86,55 de base + 21 % de IVA = 104,73
        $this->assertSame('104.73', $presupuesto->total);
        $this->assertSame([1, 2, 3], $presupuesto->lineas->pluck('orden')->all());
        $this->assertNull(session('borrador_presupuesto'));                         // el borrador se ha borrado
    }

    public function test_no_guarda_sin_cliente_ni_lineas(): void
    {
        $this->boton('guardar', ['cliente_nombre' => ''])
            ->assertSessionHasErrors()
            ->assertRedirect('/presupuestos/create');

        $errores = session('errors')->all();
        $this->assertContains('Elige un cliente registrado o escribe al menos el nombre del cliente.', $errores);
        $this->assertSame(1, Presupuesto::count());
    }

    public function test_elige_un_cliente_registrado_o_registra_uno_nuevo_al_guardar(): void
    {
        $gomez = Cliente::where('nif', '12345678Z')->first();
        $this->boton('elegir_cliente', ['buscar_cliente' => "#{$gomez->id_cliente} | Electricidad Gómez (12345678Z)"])
            ->assertRedirect('/presupuestos/create#cliente');
        $this->assertSame($gomez->id_cliente, session('borrador_presupuesto')['id_cliente']);

        // Cambiar de cliente: vuelve a "no registrado" y se registra al guardar
        $this->boton('cambiar_cliente');
        $this->boton('anadir_producto', ['producto' => 'ILU-001', 'cantidad_producto' => '1']);
        $this->boton('guardar', ['cliente_nombre' => 'Reformas Sol S.L.', 'cliente_tipo' => 'empresa',
                                 'cliente_nif' => 'B87654321', 'registrar_cliente' => '1'])->assertSessionHasNoErrors();

        $cliente = Cliente::where('nif', 'B87654321')->first();
        $this->assertNotNull($cliente);
        $this->assertSame($cliente->id_cliente, Presupuesto::latest('id_presupuesto')->first()->id_cliente);
    }

    public function test_edita_un_presupuesto_guardado(): void
    {
        $presupuesto = Presupuesto::first();
        $url = "/presupuestos/{$presupuesto->id_presupuesto}";

        // "Editar" carga el presupuesto en su propio borrador
        $this->get("$url/edit?cargar=1")->assertRedirect("$url/edit");
        $this->get("$url/edit")->assertOk()->assertSee('Mano de obra: instalación y conexionado (horas)');

        $this->boton('quitar-1', ['cliente_nombre' => 'x'], $url, 'put');          // quita la observación
        $this->boton('guardar', [], $url, 'put')->assertRedirect($url);

        $this->assertCount(3, $presupuesto->fresh()->lineas);
        $this->assertSame('Instalaciones Pérez S.L.', $presupuesto->fresh()->cliente_nombre);   // registrado: no cambia
    }

    public function test_aceptar_enviar_a_pedido_y_bloqueos(): void
    {
        $presupuesto = Presupuesto::first();
        $url = "/presupuestos/{$presupuesto->id_presupuesto}";

        // Sin aceptar no se puede enviar a pedido
        $this->post("$url/pedido")->assertSessionHasErrors();
        $this->assertSame(1, PedidoCliente::count());

        $this->post("$url/estado", ['estado' => 'aceptado'])->assertRedirect($url);
        // Aceptado: ya no se puede editar
        $this->get("$url/edit")->assertRedirect($url);

        $this->post("$url/pedido");
        $pedido = PedidoCliente::where('id_presupuesto', $presupuesto->id_presupuesto)->first();
        $this->assertSame('PED-0002/' . now()->year, $pedido->numero);
        $this->assertSame('pendiente', $pedido->estado);
        $this->assertCount(4, $pedido->lineas);
        $this->assertSame($presupuesto->total, $pedido->total);

        // Con pedido: ni otra vez a pedido, ni cambiar de estado, ni borrarlo
        $this->post("$url/pedido");
        $this->assertSame(2, PedidoCliente::count());
        $this->post("$url/estado", ['estado' => 'enviado'])->assertSessionHasErrors();
        $this->delete($url);
        $this->assertNotNull($presupuesto->fresh());

        // Si se borra el pedido, el presupuesto vuelve a poder enviarse
        $this->delete("/pedidos/{$pedido->id_pedido_cliente}")->assertRedirect('/pedidos');
        $this->assertTrue($presupuesto->fresh()->sePuedeEnviarAPedido());
    }

    public function test_borra_un_presupuesto_sin_pedido(): void
    {
        $presupuesto = Presupuesto::first();
        $this->get("/presupuestos/{$presupuesto->id_presupuesto}/borrar")->assertOk()->assertSee('¿Seguro que quieres borrarlo?');
        $this->delete("/presupuestos/{$presupuesto->id_presupuesto}")->assertRedirect('/presupuestos');
        $this->assertSame(0, Presupuesto::count());
        $this->assertDatabaseCount('lineas_presupuesto', 0);
    }

    public function test_el_pdf_se_genera(): void
    {
        $presupuesto = Presupuesto::first();

        $respuesta = $this->get("/presupuestos/{$presupuesto->id_presupuesto}/pdf");
        $respuesta->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $respuesta->getContent());

        // ?descargar=1 -> se descarga con el número como nombre (la / no vale en un nombre de archivo)
        $this->get("/presupuestos/{$presupuesto->id_presupuesto}/pdf?descargar=1")
            ->assertDownload('PTTO-0001-' . now()->year . '.pdf');
    }
}

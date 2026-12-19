<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Movimiento;
use App\Models\Producto;
use App\Models\Usuario;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductosTest extends TestCase
{
    use RefreshDatabase;

    // Antes de cada test: los datos de prueba (8 productos, 4 categorías, admin y empleado)
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function admin(): Usuario
    {
        return Usuario::where('rol', 'admin')->first();
    }

    private function empleado(): Usuario
    {
        return Usuario::where('rol', 'empleado')->first();
    }

    // Datos de un producto válido (se cambia lo que haga falta en cada test)
    private function datos(array $cambios = []): array
    {
        return array_merge([
            'codigo' => 'LED-099', 'nombre' => 'Tira LED 5m', 'id_categoria' => '', 'id_proveedor' => '',
            'precio_compra' => '2', 'precio_venta' => '3.5', 'stock' => '0', 'stock_minimo' => '1',
        ], $cambios);
    }

    public function test_el_listado_busca_y_resalta_lo_encontrado(): void
    {
        $respuesta = $this->actingAs($this->admin())->get('/productos?buscar=led');

        $respuesta->assertOk()
            ->assertSee('ILU-001')
            ->assertSee('ILU-002')
            ->assertDontSee('CAB-001')
            ->assertSee('<mark>LED</mark>', false);     // false = buscar el HTML tal cual
    }

    public function test_el_listado_filtra_por_categoria(): void
    {
        $cableado = Categoria::where('nombre', 'Cableado')->first();

        $this->actingAs($this->admin())->get('/productos?categoria=' . $cableado->id_categoria)
            ->assertSee('CAB-001')
            ->assertDontSee('ILU-001');

        $this->get('/productos?categoria=sin')->assertSee('No hay productos que coincidan');
    }

    public function test_avisa_de_los_productos_bajo_minimo(): void
    {
        $this->actingAs($this->admin())->get('/productos')
            ->assertSee('4 productos están por debajo del stock mínimo');
    }

    public function test_el_empleado_ve_los_productos_pero_no_los_puede_cambiar(): void
    {
        $producto = Producto::first();
        $this->actingAs($this->empleado());

        $this->get('/productos')->assertOk()->assertDontSee('Nuevo producto');
        $this->get('/productos/create')->assertForbidden();
        $this->post('/productos', $this->datos())->assertForbidden();
        $this->get("/productos/{$producto->id_producto}/edit")->assertForbidden();
        $this->delete("/productos/{$producto->id_producto}")->assertForbidden();
        $this->get('/importar')->assertForbidden();
        $this->assertDatabaseMissing('productos', ['codigo' => 'LED-099']);
    }

    public function test_crear_un_producto_limpia_los_datos_y_apunta_el_stock_inicial(): void
    {
        $this->actingAs($this->admin())
            ->post('/productos', $this->datos(['codigo' => ' led-099 ', 'precio_venta' => '3,50', 'stock' => '10']))
            ->assertRedirect('/productos');

        $producto = Producto::where('codigo', 'LED-099')->first();
        $this->assertNotNull($producto);                     // el código se guarda en mayúsculas y sin espacios
        $this->assertEquals(3.5, $producto->precio_venta);   // la coma decimal se entiende
        $this->assertSame(10, $producto->stock);
        // El stock inicial queda apuntado como una entrada
        $this->assertDatabaseHas('movimientos', [
            'id_producto' => $producto->id_producto, 'tipo' => 'entrada', 'cantidad' => 10, 'observaciones' => 'Stock inicial',
        ]);
    }

    public function test_no_deja_guardar_un_codigo_repetido_ni_un_precio_mal(): void
    {
        $this->actingAs($this->admin())
            ->post('/productos', $this->datos(['codigo' => 'cab-001', 'precio_venta' => 'gratis']))
            ->assertSessionHasErrors(['codigo', 'precio_venta']);

        $this->assertSame(8, Producto::count());
    }

    public function test_editar_no_cambia_el_stock(): void
    {
        $producto = Producto::where('codigo', 'CAB-001')->first();

        $this->actingAs($this->admin())
            ->put("/productos/{$producto->id_producto}", $this->datos(['codigo' => 'CAB-001', 'nombre' => 'Cable nuevo', 'stock' => '999']))
            ->assertRedirect('/productos');

        $producto->refresh();
        $this->assertSame('Cable nuevo', $producto->nombre);
        $this->assertSame(12, $producto->stock);              // sigue igual: el stock solo cambia con movimientos
    }

    public function test_no_se_borra_un_producto_con_historial(): void
    {
        $producto = Producto::where('codigo', 'CAB-001')->first();   // tiene movimientos y presupuestos
        $this->actingAs($this->admin());

        $this->get("/productos/{$producto->id_producto}/borrar")->assertSee('No se puede borrar');
        $this->delete("/productos/{$producto->id_producto}");

        $this->assertDatabaseHas('productos', ['codigo' => 'CAB-001']);
    }

    public function test_borrar_un_producto_sin_historial(): void
    {
        $producto = Producto::create(['codigo' => 'NUEVO-1', 'nombre' => 'Sin historial', 'precio_venta' => 1]);

        $this->actingAs($this->admin())
            ->delete("/productos/{$producto->id_producto}")
            ->assertRedirect('/productos');

        $this->assertDatabaseMissing('productos', ['codigo' => 'NUEVO-1']);
    }

    public function test_subir_ver_y_quitar_la_foto(): void
    {
        Storage::fake('local');      // un disco de mentira: no se escriben archivos de verdad
        $this->actingAs($this->admin())
            ->post('/productos', $this->datos(['foto' => UploadedFile::fake()->image('tira.jpg', 400, 300)]));

        $producto = Producto::where('codigo', 'LED-099')->first();
        $this->assertNotNull($producto->foto);
        Storage::assertExists($producto->foto);

        // La foto se ve con sesión (también un empleado)...
        $this->actingAs($this->empleado())->get("/productos/{$producto->id_producto}/foto")->assertOk();

        // ...y al marcar "Quitar la foto" se borra del disco
        $archivo = $producto->foto;
        $this->actingAs($this->admin())
            ->put("/productos/{$producto->id_producto}", $this->datos(['quitar_foto' => '1']));
        $this->assertNull($producto->refresh()->foto);
        Storage::assertMissing($archivo);
    }

    public function test_sin_sesion_no_se_ven_las_fotos(): void
    {
        $producto = Producto::first();
        $this->get("/productos/{$producto->id_producto}/foto")->assertRedirect('/login');
    }

    public function test_rechaza_un_archivo_que_no_es_una_imagen(): void
    {
        Storage::fake('local');
        $this->actingAs($this->admin())
            ->post('/productos', $this->datos(['foto' => UploadedFile::fake()->create('foto.jpg', 10, 'text/plain')]))
            ->assertSessionHasErrors('foto');

        $this->assertDatabaseMissing('productos', ['codigo' => 'LED-099']);
    }
}

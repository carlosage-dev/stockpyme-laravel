<?php

namespace Tests\Feature;

use App\Models\Factura;
use App\Models\Movimiento;
use App\Models\Producto;
use App\Models\Usuario;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\EjemplosSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InformesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_el_administrador_ve_el_stock_a_precio_de_compra(): void
    {
        $this->actingAs(Usuario::where('rol', 'admin')->first());
        $respuesta = $this->get('/informes')->assertOk()
            ->assertSee('1.214,40 €')                   // suma de stock x precio de compra de los 8 productos
            ->assertSee('a precio de compra · 267 unidades')
            ->assertSee('const DATOS_INFORMES', false);

        // Datos de los gráficos: los movimientos del seeder (entrada de 10 y salidas de 3 y 2)
        $datos = $respuesta->viewData('datosGraficos');
        $this->assertCount(12, $datos['meses']['etiquetas']);
        $this->assertSame(10, array_sum($datos['meses']['entradas']));
        $this->assertSame(5, array_sum($datos['meses']['salidas']));
        $this->assertSame([3, 2], $datos['masSalidas']['valores']);
        $this->assertStringStartsWith('CAB-001 · ', $datos['masSalidas']['etiquetas'][0]);
        $this->assertSame([1, 0, 0, 0], $datos['presupuestos']['valores']);     // un borrador
    }

    public function test_el_empleado_lo_ve_a_precio_de_venta(): void
    {
        $this->actingAs(Usuario::where('rol', 'empleado')->first());
        $this->get('/informes')->assertOk()
            ->assertSee('2.103,10 €')
            ->assertSee('a precio de venta')
            ->assertDontSee('1.214,40 €');
    }

    public function test_sin_movimientos_no_dibuja_graficos_vacios(): void
    {
        Movimiento::query()->delete();
        $this->actingAs(Usuario::where('rol', 'admin')->first());
        $this->get('/informes')->assertOk()
            ->assertSee('Todavía no hay movimientos')
            ->assertSee('Todavía no ha salido nada')
            ->assertDontSee('id="graficoMeses"', false);
    }

    public function test_los_datos_de_ejemplo_no_cambian_el_stock_y_no_se_repiten(): void
    {
        $stockAntes = Producto::orderBy('codigo')->pluck('stock')->all();

        $this->seed(EjemplosSeeder::class);
        $movimientos = Movimiento::count();
        $this->assertGreaterThan(300, $movimientos);
        $this->assertSame($stockAntes, Producto::orderBy('codigo')->pluck('stock')->all());

        // Dos facturas: una cobrada y otra vencida
        $this->assertSame(1, Factura::conEstado('cobrada')->count());
        $this->assertSame(1, Factura::conEstado('vencida')->count());

        // Si se vuelven a cargar, no se duplican
        $this->seed(EjemplosSeeder::class);
        $this->assertSame($movimientos, Movimiento::count());

        // 2 presupuestos aceptados de 3 contestados = 67 %
        $this->actingAs(Usuario::where('rol', 'admin')->first());
        $this->get('/informes')->assertOk()->assertSee('67 %')->assertSee('2 de 3 contestados');
    }
}

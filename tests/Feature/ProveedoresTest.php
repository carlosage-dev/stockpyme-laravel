<?php

namespace Tests\Feature;

use App\Models\Producto;
use App\Models\Proveedor;
use App\Models\Usuario;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProveedoresTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        // Las compras solo las lleva el administrador
        $this->actingAs(Usuario::where('rol', 'admin')->first());
    }

    public function test_el_listado_busca_por_nombre_o_cif(): void
    {
        $this->get('/proveedores?buscar=A11223344')->assertOk()
            ->assertSee('Iluminación Global')
            ->assertDontSee('Distribuciones Eléctricas Centro');
    }

    public function test_da_de_alta_un_proveedor_y_limpia_el_cif(): void
    {
        $this->post('/proveedores', [
            'nombre' => 'Cables del Sur S.L.', 'cif' => 'b-12.345.674', 'contacto' => 'Ana López',
            'email' => 'pedidos@cablesur.es', 'telefono' => '+34 910 000 030', 'direccion' => '',
        ])->assertSessionHasNoErrors();

        $proveedor = Proveedor::where('nombre', 'Cables del Sur S.L.')->first();
        $this->assertSame('B12345674', $proveedor->cif);
        $this->assertNull($proveedor->direccion);
    }

    public function test_el_cif_es_obligatorio_valido_y_no_se_repite(): void
    {
        $this->post('/proveedores', ['nombre' => 'Sin CIF', 'cif' => ''])->assertSessionHasErrors('cif');
        $this->post('/proveedores', ['nombre' => 'CIF malo', 'cif' => 'B1234567X'])->assertSessionHasErrors('cif');
        $this->post('/proveedores', ['nombre' => 'Repetido', 'cif' => 'B87654321'])
            ->assertSessionHasErrors(['cif' => 'Ya existe un proveedor con ese CIF/NIF.']);

        // Al editar, su propio CIF no cuenta como repetido
        $centro = Proveedor::where('cif', 'B87654321')->first();
        $this->put("/proveedores/{$centro->id_proveedor}", ['nombre' => 'Centro (nuevo nombre)', 'cif' => 'B87654321'])
            ->assertSessionHasNoErrors();
        $this->assertSame('Centro (nuevo nombre)', $centro->fresh()->nombre);
    }

    public function test_la_ficha_avisa_de_lo_que_esta_bajo_minimo(): void
    {
        $centro = Proveedor::where('cif', 'B87654321')->first();
        $this->get("/proveedores/{$centro->id_proveedor}")->assertOk()
            ->assertSee('3 productos suyos están')          // CAB-002, PRO-002 y MEC-002
            ->assertSee('Pedir lo que falta')
            ->assertSee('PC-0001/' . now()->year);
    }

    public function test_no_se_borra_si_tiene_pedidos_y_si_no_sus_productos_quedan_sin_proveedor(): void
    {
        $centro = Proveedor::where('cif', 'B87654321')->first();
        $this->get("/proveedores/{$centro->id_proveedor}/borrar")->assertOk()->assertSee('No se puede borrar');
        $this->delete("/proveedores/{$centro->id_proveedor}");
        $this->assertNotNull($centro->fresh());

        $global = Proveedor::where('cif', 'A11223344')->first();
        $this->get("/proveedores/{$global->id_proveedor}/borrar")->assertOk()->assertSee('2 productos lo tienen');
        $this->delete("/proveedores/{$global->id_proveedor}")->assertRedirect('/proveedores');
        $this->assertNull($global->fresh());
        $this->assertNull(Producto::where('codigo', 'ILU-001')->value('id_proveedor'));
    }

    public function test_el_empleado_no_entra_en_compras(): void
    {
        $this->actingAs(Usuario::where('rol', 'empleado')->first());
        $this->get('/proveedores')->assertForbidden();
        $this->get('/compras')->assertForbidden();
        $this->get('/productos')->assertOk()->assertDontSee('Pedir a');
    }
}

<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Usuario;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClientesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        // Las ventas las lleva también el empleado
        $this->actingAs(Usuario::where('rol', 'empleado')->first());
    }

    public function test_el_listado_busca_y_filtra_por_tipo(): void
    {
        $this->get('/clientes?buscar=Gómez')->assertOk()
            ->assertSee('<mark>Gómez</mark>', false)
            ->assertDontSee('Laura Martín');

        $this->get('/clientes?tipo=particular')->assertOk()
            ->assertSee('Laura Martín')
            ->assertDontSee('Instalaciones Pérez');
    }

    public function test_da_de_alta_un_cliente_y_limpia_el_nif(): void
    {
        $this->post('/clientes', [
            'nombre' => 'Reformas Sol S.L.', 'tipo' => 'empresa', 'nif' => 'b-87.654.321',
            'email' => 'info@reformassol.es', 'telefono' => '+34 600 111 222', 'direccion' => '',
        ])->assertSessionHasNoErrors();

        $cliente = Cliente::where('nombre', 'Reformas Sol S.L.')->first();
        $this->assertSame('B87654321', $cliente->nif);
        $this->assertNull($cliente->direccion);
    }

    public function test_valida_nif_obligatorio_en_empresas_y_que_no_se_repita(): void
    {
        $this->post('/clientes', ['nombre' => 'Empresa sin NIF', 'tipo' => 'empresa', 'nif' => ''])
            ->assertSessionHasErrors(['nif' => 'El NIF/CIF es obligatorio para las empresas.']);

        $this->post('/clientes', ['nombre' => 'Otra Pérez', 'tipo' => 'empresa', 'nif' => 'B12345678'])
            ->assertSessionHasErrors(['nif' => 'Ya existe un cliente con ese NIF/CIF.']);

        $this->post('/clientes', ['nombre' => 'Mal NIF', 'tipo' => 'particular', 'nif' => '12345678A', 'telefono' => 'abc'])
            ->assertSessionHasErrors(['nif', 'telefono']);

        // Un particular puede no tener NIF
        $this->post('/clientes', ['nombre' => 'Pedro Ruiz', 'tipo' => 'particular'])->assertSessionHasNoErrors();
    }

    public function test_al_editar_puede_guardar_su_propio_nif(): void
    {
        $perez = Cliente::where('nif', 'B12345678')->first();

        $this->put("/clientes/{$perez->id_cliente}", [
            'nombre' => 'Instalaciones Pérez e Hijos S.L.', 'tipo' => 'empresa', 'nif' => 'B12345678',
        ])->assertRedirect("/clientes/{$perez->id_cliente}");

        $this->assertSame('Instalaciones Pérez e Hijos S.L.', $perez->fresh()->nombre);
    }

    public function test_la_ficha_ensena_sus_presupuestos_y_pedidos(): void
    {
        $perez = Cliente::where('nif', 'B12345678')->first();
        $this->get("/clientes/{$perez->id_cliente}")->assertOk()->assertSee('PTTO-0001/' . now()->year);
    }

    public function test_no_borra_un_cliente_con_documentos_pero_si_uno_sin_ellos(): void
    {
        $perez = Cliente::where('nif', 'B12345678')->first();
        $this->get("/clientes/{$perez->id_cliente}/borrar")->assertOk()->assertSee('No se puede borrar');
        $this->delete("/clientes/{$perez->id_cliente}");
        $this->assertNotNull($perez->fresh());

        $laura = Cliente::where('nombre', 'Laura Martín')->first();
        $this->delete("/clientes/{$laura->id_cliente}")->assertRedirect('/clientes');
        $this->assertNull($laura->fresh());
    }
}

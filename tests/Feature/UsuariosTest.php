<?php

namespace Tests\Feature;

use App\Models\Movimiento;
use App\Models\Producto;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UsuariosTest extends TestCase
{
    use RefreshDatabase;

    public function test_un_empleado_no_puede_entrar_en_usuarios(): void
    {
        $empleado = Usuario::factory()->create();
        $this->actingAs($empleado);   // actingAs = hacer las peticiones con la sesión de ese usuario

        $this->get('/usuarios')->assertForbidden();
        $this->get('/usuarios/create')->assertForbidden();

        // Ni aunque mande el formulario a mano
        $this->post('/usuarios', [
            'nombre' => 'Colado', 'email' => 'colado@correo.es', 'rol' => 'admin',
            'password' => 'demo1234', 'password_confirmation' => 'demo1234',
        ])->assertForbidden();
        $this->assertDatabaseMissing('usuarios', ['email' => 'colado@correo.es']);
    }

    public function test_un_empleado_no_ve_el_menu_de_usuarios(): void
    {
        $this->actingAs(Usuario::factory()->create());

        $this->get('/')->assertOk()->assertDontSee('/usuarios');
    }

    public function test_el_admin_crea_un_empleado(): void
    {
        $this->actingAs(Usuario::factory()->admin()->create());

        $respuesta = $this->post('/usuarios', [
            'nombre' => 'Luis Pérez', 'email' => 'Luis@Correo.es', 'rol' => 'empleado',
            'password' => 'clave1234', 'password_confirmation' => 'clave1234',
        ]);

        $respuesta->assertRedirect('/usuarios');
        $luis = Usuario::where('email', 'luis@correo.es')->first();     // guardado en minúsculas
        $this->assertNotNull($luis);
        $this->assertSame('empleado', $luis->rol);
        $this->assertTrue(Hash::check('clave1234', $luis->password_hash)); // se guarda el hash, no la contraseña
    }

    public function test_la_validacion_avisa_de_los_errores(): void
    {
        $this->actingAs(Usuario::factory()->admin()->create(['email' => 'jefe@correo.es']));

        $this->post('/usuarios', [
            'nombre' => '', 'email' => 'jefe@correo.es', 'rol' => 'otro',
            'password' => 'corta', 'password_confirmation' => 'distinta',
        ])->assertSessionHasErrors(['nombre', 'email', 'rol', 'password']);

        $this->assertSame(1, Usuario::count());
    }

    public function test_editar_sin_escribir_contrasena_deja_la_que_tenia(): void
    {
        $this->actingAs(Usuario::factory()->admin()->create());
        $ana = Usuario::factory()->create();
        $hashAntes = $ana->password_hash;

        $this->put("/usuarios/{$ana->id_usuario}", [
            'nombre' => 'Ana María', 'email' => $ana->email, 'rol' => 'admin',
        ])->assertRedirect('/usuarios');

        $ana->refresh();
        $this->assertSame('Ana María', $ana->nombre);
        $this->assertSame('admin', $ana->rol);
        $this->assertSame($hashAntes, $ana->password_hash);
    }

    public function test_el_admin_no_puede_quitarse_el_rol_ni_borrarse(): void
    {
        $jefe = Usuario::factory()->admin()->create();
        $this->actingAs($jefe);

        // Aunque mande rol=empleado, se ignora
        $this->put("/usuarios/{$jefe->id_usuario}", ['nombre' => $jefe->nombre, 'email' => $jefe->email, 'rol' => 'empleado']);
        $this->assertSame('admin', $jefe->refresh()->rol);

        $this->delete("/usuarios/{$jefe->id_usuario}")->assertSessionHasErrors('usuario');
        $this->assertDatabaseHas('usuarios', ['id_usuario' => $jefe->id_usuario]);
    }

    public function test_borrar_un_usuario_no_borra_lo_que_hizo(): void
    {
        $this->actingAs(Usuario::factory()->admin()->create());
        $ana = Usuario::factory()->create();
        $producto = Producto::create(['codigo' => 'P-1', 'nombre' => 'Prueba', 'stock' => 5]);
        $movimiento = Movimiento::create(['id_producto' => $producto->id_producto, 'tipo' => 'entrada',
                                          'cantidad' => 5, 'id_usuario' => $ana->id_usuario]);

        $this->get("/usuarios/{$ana->id_usuario}/borrar")->assertOk()->assertSee('¿Seguro que quieres borrarlo?');
        $this->delete("/usuarios/{$ana->id_usuario}")->assertRedirect('/usuarios');

        $this->assertDatabaseMissing('usuarios', ['id_usuario' => $ana->id_usuario]);
        $this->assertNull($movimiento->refresh()->id_usuario);         // ON DELETE SET NULL
    }

    public function test_un_usuario_que_no_existe_da_404(): void
    {
        $this->actingAs(Usuario::factory()->admin()->create());

        $this->get('/usuarios/999/edit')->assertNotFound();
    }
}

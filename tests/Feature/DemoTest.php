<?php

namespace Tests\Feature;

use App\Models\Usuario;
use Database\Seeders\UsuariosSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// La DEMO ONLINE (Render): enlaces con https detrás del proxy, aviso de demo y usuarios de prueba protegidos
class DemoTest extends TestCase
{
    use RefreshDatabase;

    private Usuario $admin;
    private Usuario $empleado;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(UsuariosSeeder::class);
        $this->admin = Usuario::where('email', 'admin@stockpyme.test')->first();
        $this->empleado = Usuario::where('email', 'empleado@stockpyme.test')->first();
    }

    // Lo que hace Render: recibe la visita por https y nos la pasa por http con la cabecera X-Forwarded-Proto
    public function test_detras_del_proxy_los_enlaces_van_por_https(): void
    {
        $this->withHeaders(['X-Forwarded-Proto' => 'https', 'X-Forwarded-Port' => '443'])
            ->get('/login')->assertOk()
            ->assertSee('href="https://localhost/css/estilos.css"', false);
    }

    public function test_en_la_demo_online_sale_el_aviso(): void
    {
        config(['app.demo_online' => true]);
        $this->get('/login')->assertSee('Es una demo');
        $this->actingAs($this->admin)->get('/')->assertSee('Demo · se reinicia sola');
    }

    public function test_fuera_de_la_demo_no_hay_aviso_y_los_usuarios_se_pueden_editar(): void
    {
        config(['app.demo_online' => false]);
        $this->actingAs($this->admin);
        $this->get('/')->assertDontSee('Demo · se reinicia sola');
        $this->get("/usuarios/{$this->empleado->id_usuario}/edit")->assertOk();
    }

    public function test_en_la_demo_online_los_usuarios_de_prueba_no_se_tocan(): void
    {
        config(['app.demo_online' => true]);
        $this->actingAs($this->admin);
        $hashAntes = $this->empleado->password_hash;

        $this->get('/usuarios')->assertSee('Usuario de prueba');
        $this->get("/usuarios/{$this->empleado->id_usuario}/edit")
            ->assertRedirect('/usuarios')->assertSessionHasErrors('usuario');

        // Ni aunque se mande el formulario a mano
        $this->put("/usuarios/{$this->empleado->id_usuario}", [
            'nombre' => 'Otro', 'email' => 'empleado@stockpyme.test', 'rol' => 'admin',
            'password' => 'otraclave1', 'password_confirmation' => 'otraclave1',
        ])->assertSessionHasErrors('usuario');
        $this->delete("/usuarios/{$this->empleado->id_usuario}")->assertSessionHasErrors('usuario');

        $empleado = $this->empleado->fresh();
        $this->assertNotNull($empleado);
        $this->assertSame('empleado', $empleado->rol);
        $this->assertSame($hashAntes, $empleado->password_hash);
    }

    public function test_en_la_demo_online_se_puede_crear_otro_usuario_y_cambiarlo(): void
    {
        config(['app.demo_online' => true]);
        $this->actingAs($this->admin);

        $this->post('/usuarios', [
            'nombre' => 'Visitante', 'email' => 'visitante@correo.es', 'rol' => 'empleado',
            'password' => 'clave1234', 'password_confirmation' => 'clave1234',
        ])->assertRedirect('/usuarios');
        $nuevo = Usuario::where('email', 'visitante@correo.es')->first();

        $this->get("/usuarios/{$nuevo->id_usuario}/edit")->assertOk();
        $this->delete("/usuarios/{$nuevo->id_usuario}")->assertRedirect('/usuarios');
        $this->assertNull($nuevo->fresh());
    }
}

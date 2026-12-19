<?php

namespace Tests\Feature;

use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

// TESTS: código que prueba la aplicación solo. Se lanzan con:  php artisan test
// RefreshDatabase = cada test empieza con la base de datos vacía (en memoria, no toca la de verdad)
class LoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_sin_sesion_te_manda_al_login(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->get('/usuarios')->assertRedirect('/login');
    }

    public function test_la_pantalla_de_login_se_ve(): void
    {
        $this->get('/login')->assertOk()->assertSee('Inicia sesión');
    }

    public function test_entra_con_email_y_contrasena_correctos(): void
    {
        $ana = Usuario::factory()->create(['email' => 'ana@correo.es']);

        // El email en mayúsculas también vale: se pasa a minúsculas antes de buscarlo
        $respuesta = $this->post('/login', ['email' => 'ANA@correo.es', 'password' => 'demo1234']);

        $respuesta->assertRedirect('/');
        $this->assertAuthenticatedAs($ana);
    }

    public function test_no_entra_con_la_contrasena_mal(): void
    {
        Usuario::factory()->create(['email' => 'ana@correo.es']);

        $respuesta = $this->post('/login', ['email' => 'ana@correo.es', 'password' => 'otra-cosa']);

        $respuesta->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_cerrar_sesion(): void
    {
        $this->actingAs(Usuario::factory()->create());

        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_frena_a_quien_prueba_muchas_contrasenas(): void
    {
        Usuario::factory()->create(['email' => 'ana@correo.es']);

        for ($i = 1; $i <= 5; $i++) {
            $this->post('/login', ['email' => 'ana@correo.es', 'password' => 'mal' . $i]);
        }
        // Tras 5 fallos en el mismo minuto, ni con la contraseña buena se deja probar
        $this->post('/login', ['email' => 'ana@correo.es', 'password' => 'demo1234'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertStringContainsString('Demasiados intentos', session('errors')->first('email'));
    }

    public function test_los_logins_correctos_no_cuentan_para_el_freno(): void
    {
        Usuario::factory()->create(['email' => 'ana@correo.es']);

        // Entrar y salir 7 veces seguidas (como al probar la demo con los dos usuarios)
        for ($i = 1; $i <= 7; $i++) {
            $this->post('/login', ['email' => 'ana@correo.es', 'password' => 'demo1234'])->assertRedirect('/');
            $this->post('/logout');
        }
        $this->assertGuest();
    }

    public function test_un_usuario_borrado_pierde_la_sesion(): void
    {
        $ana = Usuario::factory()->create(['email' => 'ana@correo.es']);
        $this->post('/login', ['email' => 'ana@correo.es', 'password' => 'demo1234']);
        $this->get('/')->assertOk();

        $ana->delete();

        // Laravel vuelve a leer el usuario de la BD en cada petición: si ya no existe, fuera.
        // (Dentro de un test recuerda el usuario entre peticiones; forgetGuards() hace como si fuera una nueva)
        Auth::forgetGuards();
        $this->get('/')->assertRedirect('/login');
    }
}

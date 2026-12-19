<?php

namespace Tests\Feature;

use App\Models\Presupuesto;
use App\Models\Usuario;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InicioTest extends TestCase
{
    use RefreshDatabase;

    // Antes de cada test se cargan los datos de prueba (los mismos de la demo)
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_el_inicio_resume_el_almacen(): void
    {
        $this->actingAs(Usuario::where('rol', 'empleado')->first());

        $this->get('/')
            ->assertOk()
            ->assertSee('Hola, Ana López')
            ->assertSee('CAB-002')            // está por debajo del mínimo
            ->assertDontSee('ILU-001')        // este no (140 de stock, mínimo 50) ni ha tenido movimientos
            ->assertSee('193,60 €');          // el pedido PED-0001 por servir
    }

    public function test_los_totales_de_los_documentos_de_prueba(): void
    {
        // 2 x 55 + 4 x 11,90 con un 10 % de descuento + 3 h x 35 = 257,84 de base + 21 % de IVA
        $presupuesto = Presupuesto::first();
        $totales = $presupuesto->calcularTotales();

        $this->assertSame(257.84, $totales['base']);
        $this->assertSame(54.15, $totales['cuota_iva']);
        $this->assertSame(311.99, $totales['total']);
        $this->assertEquals('311.99', $presupuesto->total);
    }
}

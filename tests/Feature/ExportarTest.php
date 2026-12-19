<?php

namespace Tests\Feature;

use App\Models\Usuario;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Tests\TestCase;

class ExportarTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    // Descarga el Excel de una dirección y lo abre con PhpSpreadsheet para mirar dentro
    private function descargar(string $url, string $rol = 'admin'): Worksheet
    {
        $respuesta = $this->actingAs(Usuario::where('rol', $rol)->first())->get($url);
        $respuesta->assertOk()->assertDownload();

        $ruta = tempnam(sys_get_temp_dir(), 'xlsx');
        file_put_contents($ruta, $respuesta->streamedContent());
        return IOFactory::load($ruta)->getActiveSheet();
    }

    public function test_el_admin_descarga_el_inventario_con_precios_de_compra(): void
    {
        $hoja = $this->descargar('/productos/exportar');

        $this->assertSame('Código', $hoja->getCell('A1')->getValue());
        $this->assertSame('Precio compra', $hoja->getCell('G1')->getValue());
        $this->assertSame('Aviso', $hoja->getCell('J1')->getValue());
        // Fila 3 = CAB-002 (van por orden de código), que está bajo mínimo
        $this->assertSame('CAB-002', $hoja->getCell('A3')->getValue());
        $this->assertSame('Bajo mínimo', $hoja->getCell('J3')->getValue());
        // Fila del total, con su fórmula
        $this->assertSame('TOTAL', $hoja->getCell('A10')->getValue());
        $this->assertSame('=SUM(E2:E9)', $hoja->getCell('E10')->getValue());
    }

    public function test_el_empleado_descarga_el_inventario_sin_precios_de_compra(): void
    {
        $hoja = $this->descargar('/productos/exportar', 'empleado');

        $titulos = $hoja->rangeToArray('A1:J1')[0];
        $this->assertNotContains('Precio compra', $titulos);
        $this->assertNotContains('Proveedor', $titulos);
        $this->assertSame('Valor del stock (PVP)', $hoja->getCell('G1')->getValue());
    }

    public function test_exporta_los_movimientos_con_los_filtros_puestos(): void
    {
        $hoja = $this->descargar('/movimientos/exportar?buscar=CAB-001');

        // 2 movimientos de CAB-001: +10 y -3, del más antiguo al más nuevo
        $this->assertSame('CAB-001', $hoja->getCell('C2')->getValue());
        $this->assertSame(10, $hoja->getCell('E2')->getValue());
        $this->assertSame(-3, $hoja->getCell('E3')->getValue());
        $this->assertSame('Total entradas', $hoja->getCell('D5')->getValue());
    }

    public function test_no_exporta_si_no_hay_movimientos_o_las_fechas_no_valen(): void
    {
        $this->actingAs(Usuario::where('rol', 'admin')->first());

        $this->get('/movimientos/exportar?desde=2000-01-01&hasta=2000-01-02')
            ->assertRedirect('/movimientos')->assertSessionHasErrors();
        $this->get('/movimientos/exportar?desde=mañana')
            ->assertRedirect('/movimientos')->assertSessionHasErrors();
    }
}

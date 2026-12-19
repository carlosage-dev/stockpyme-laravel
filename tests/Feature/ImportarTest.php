<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Importacion;
use App\Models\Movimiento;
use App\Models\Producto;
use App\Models\Usuario;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class ImportarTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Storage::fake('local');
        $this->actingAs(Usuario::where('rol', 'admin')->first());
    }

    // Crea un Excel "desordenado" como los de verdad: título arriba, cabecera en la fila 3,
    // precios con € y coma, unidades con texto, una fila vacía y filas con errores
    private function excelDesordenado(): UploadedFile
    {
        $libro = new Spreadsheet();
        $libro->getActiveSheet()->fromArray([
            ['INVENTARIO TIENDA', null, null, null, null, null, null],
            [null, null, null, null, null, null, null],
            ['Ref.', 'Descripción del artículo', 'Familia', 'P. Coste', 'PVP', 'Uds', 'Mín.'],
            [' cab-001 ', 'Cable unipolar 2,5mm rollo 100m', 'cableado', '38,50', '57,00 €', '12', '5'],   // sube el PVP
            ['led-100', 'Tira LED 5m', 'ILUMINACION', '3,20', '5,95 €', '20 uds', '5'],                     // nuevo
            ['ilu-001', null, null, null, null, '100', null],                                               // menos stock
            [null, 'Sin código', null, '1', '2', '3', '1'],                                                 // error
            ['xyz-1', 'Producto raro', 'Nueva familia', '10', '8', '-4', '0'],                              // error: stock -4
            [null, null, null, null, null, null, null],                                                     // vacía: se salta
            ['led-100', 'Repetido', null, '1', '2', '3', '1'],                                              // error: repetido
        ]);
        $ruta = tempnam(sys_get_temp_dir(), 'xlsx');
        (new Xlsx($libro))->save($ruta);
        // true = "archivo de prueba": Laravel no comprueba que venga de una subida de verdad
        return new UploadedFile($ruta, 'inventario tienda.xlsx', null, null, true);
    }

    // Lo que se elige en los desplegables del paso 2 (columna => dato)
    private function columnas(): array
    {
        return ['codigo', 'nombre', 'categoria', 'precio_compra', 'precio_venta', 'stock', 'stock_minimo'];
    }

    public function test_importar_un_excel_desordenado_de_principio_a_fin(): void
    {
        // PASO 1: subir
        $this->post('/importar/subir', ['archivo' => $this->excelDesordenado()])->assertRedirect('/importar');

        // PASO 2: vista previa con las columnas adivinadas
        $this->get('/importar')->assertOk()
            ->assertSee('Asignar columnas')
            ->assertSee('cabecera detectada en la fila 3');

        $this->post('/importar/columnas', ['hoja' => 0, 'columnas' => $this->columnas()])->assertRedirect('/importar');

        // PASO 3: revisión. 3 correctas (1 nueva, 2 a actualizar) y 3 con errores
        $this->get('/importar')->assertOk()
            ->assertSee('1 nuevas')
            ->assertSee('2 a actualizar')
            ->assertSee('Falta el código')
            ->assertSee('Código repetido: ya aparece en la fila 5')
            ->assertSee('Stock no válido');

        // Se corrige el stock de XYZ-1 (está en la posición 4 de los registros) y se revalida
        $this->post('/importar/revalidar', ['filas' => [4 => ['stock' => '4']]]);
        $this->get('/importar')->assertSee('Se vende por debajo del precio de compra');

        // PASO 4: guardar
        $this->post('/importar/confirmar')->assertRedirect('/importar');
        $this->get('/importar')->assertSee('2 productos nuevos, 2 actualizados, 0 sin cambios y 2 filas con errores descartadas');

        // Producto nuevo, con su categoría encontrada aunque venga sin tilde y en mayúsculas
        $tira = Producto::where('codigo', 'LED-100')->first();
        $this->assertSame('Iluminación', $tira->categoria->nombre);
        $this->assertSame(20, $tira->stock);
        $this->assertEquals(5.95, $tira->precio_venta);

        // Producto que ya existía: solo cambia lo que viene en el Excel
        $this->assertEquals(57, Producto::where('codigo', 'CAB-001')->value('precio_venta'));

        // El stock que baja se ajusta con una salida por la diferencia (140 -> 100)
        $this->assertSame(100, Producto::where('codigo', 'ILU-001')->value('stock'));
        $this->assertDatabaseHas('movimientos', ['tipo' => 'salida', 'cantidad' => 40, 'observaciones' => 'Ajuste por importación Excel']);

        // La categoría que no existía se crea
        $this->assertTrue(Categoria::where('nombre', 'Nueva familia')->exists());

        // Queda constancia de la importación y el archivo subido se borra
        $importacion = Importacion::first();
        $this->assertSame('inventario tienda.xlsx', $importacion->nombre_archivo);
        $this->assertSame(4, $importacion->filas_ok);
        $this->assertSame(2, $importacion->filas_error);
        $this->assertSame([], Storage::allFiles('importaciones'));
    }

    public function test_hay_que_decir_que_columna_es_el_codigo(): void
    {
        $this->post('/importar/subir', ['archivo' => $this->excelDesordenado()]);
        $columnas = $this->columnas();
        $columnas[0] = '';      // "No importar" en la columna del código

        $this->post('/importar/columnas', ['hoja' => 0, 'columnas' => $columnas]);
        $this->get('/importar')->assertSee('Tienes que indicar qué columna es el Código');
    }

    public function test_cancelar_borra_el_archivo_y_no_guarda_nada(): void
    {
        $this->post('/importar/subir', ['archivo' => $this->excelDesordenado()]);
        $this->post('/importar/columnas', ['hoja' => 0, 'columnas' => $this->columnas()]);

        $this->post('/importar/cancelar')->assertRedirect('/importar');

        $this->get('/importar')->assertSee('Subir archivo');
        $this->assertSame([], Storage::allFiles('importaciones'));
        $this->assertFalse(Producto::where('codigo', 'LED-100')->exists());
    }

    public function test_solo_admite_excel_o_csv(): void
    {
        $this->post('/importar/subir', ['archivo' => UploadedFile::fake()->create('fotos.zip', 10)])
            ->assertSessionHasErrors('archivo');
    }
}

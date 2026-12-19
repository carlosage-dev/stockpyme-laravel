<?php

namespace Tests\Unit;

use App\Excel\Importador;
use App\Excel\LimpiadorDatos;
use PHPUnit\Framework\TestCase;

// Tests de cómo se limpian los datos sucios de un Excel y cómo se adivinan las columnas.
// No necesitan Laravel ni base de datos: por eso extienden el TestCase de PHPUnit.
class LimpiezaExcelTest extends TestCase
{
    public function test_entiende_los_precios_escritos_de_muchas_formas(): void
    {
        $this->assertSame(38.5, LimpiadorDatos::limpiarPrecio('38,50 €'));
        $this->assertSame(1234.5, LimpiadorDatos::limpiarPrecio('1.234,50'));
        $this->assertSame(9.8, LimpiadorDatos::limpiarPrecio('9.80'));
        $this->assertSame(12.5, LimpiadorDatos::limpiarPrecio(12.5));       // Excel ya da un número
        $this->assertNull(LimpiadorDatos::limpiarPrecio('gratis'));
        $this->assertNull(LimpiadorDatos::limpiarPrecio('-3'));
    }

    public function test_entiende_las_cantidades_con_texto(): void
    {
        $this->assertSame(7, LimpiadorDatos::limpiarEntero('7 uds'));
        $this->assertSame(20, LimpiadorDatos::limpiarEntero('20 unidades'));
        $this->assertSame(7, LimpiadorDatos::limpiarEntero(7.0));           // Excel guarda 7 como 7.0
        $this->assertNull(LimpiadorDatos::limpiarEntero('-4'));
        $this->assertNull(LimpiadorDatos::limpiarEntero('2.5'));
        $this->assertNull(LimpiadorDatos::limpiarEntero('cuarenta'));
    }

    public function test_limpia_codigos_y_categorias(): void
    {
        $this->assertSame('CAB-003', LimpiadorDatos::limpiarCodigo(' cab-003 '));
        $this->assertSame('Iluminación', LimpiadorDatos::limpiarCategoria('ILUMINACIÓN'));
        $this->assertSame('Cable unipolar', LimpiadorDatos::limpiarTexto('  Cable   unipolar '));
    }

    public function test_adivina_las_columnas_por_sus_titulos(): void
    {
        $cabecera = ['Ref.', 'Descripción del artículo', 'Familia', 'P. Coste', 'PVP', 'Uds', 'Mín.', 'Notas'];

        $this->assertSame([
            'codigo' => 0, 'categoria' => 2, 'precio_compra' => 3, 'precio_venta' => 4,
            'stock' => 5, 'stock_minimo' => 6, 'nombre' => 1,
        ], Importador::adivinarMapa($cabecera));
    }

    public function test_encuentra_la_cabecera_aunque_haya_un_titulo_encima(): void
    {
        $filas = [
            ['INVENTARIO', null, null],
            [null, null, null],
            ['Código', 'Nombre', 'PVP'],
            ['A-1', 'Algo', '3'],
        ];
        $this->assertSame(2, Importador::detectarCabecera($filas));
    }

    public function test_no_deja_elegir_el_mismo_dato_en_dos_columnas(): void
    {
        [$mapa, $errores] = Importador::columnasAMapa(['codigo', 'nombre', 'nombre']);

        $this->assertSame(['codigo' => 0, 'nombre' => 1], $mapa);
        $this->assertSame(['Has elegido "Nombre" en dos columnas'], $errores);
    }
}

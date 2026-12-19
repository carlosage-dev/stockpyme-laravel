<?php

namespace Tests\Unit;

use App\Models\LineaPresupuesto;
use App\Models\Presupuesto;
use Tests\TestCase;

// Tests de los cálculos de importes y totales (no usan la base de datos)
class CalculoDocumentosTest extends TestCase
{
    // Crea una línea en memoria, sin guardarla
    private function linea(string $tipo, float $cantidad, float $precio, float $descuento, float $iva): LineaPresupuesto
    {
        return new LineaPresupuesto([
            'tipo' => $tipo,
            'descripcion' => 'Prueba',
            'cantidad' => $cantidad,
            'precio_unitario' => $precio,
            'descuento' => $descuento,
            'iva' => $iva,
        ]);
    }

    public function test_el_importe_de_una_linea_aplica_el_descuento(): void
    {
        // 3 x 10 € con un 10 % de descuento = 27 €
        $this->assertSame(27.0, $this->linea('producto', 3, 10, 10, 21)->importe());
    }

    public function test_el_importe_se_redondea_a_dos_decimales(): void
    {
        // 3 x 3,33 € con un 5 % de descuento = 9,4905 -> 9,49 €
        $this->assertSame(9.49, $this->linea('producto', 3, 3.33, 5, 21)->importe());
    }

    public function test_una_observacion_no_tiene_importe(): void
    {
        $this->assertSame(0.0, (float) $this->linea('observacion', 0, 0, 0, 0)->importe());
    }

    public function test_los_totales_separan_el_iva_por_tipos(): void
    {
        $presupuesto = new Presupuesto();
        $presupuesto->setRelation('lineas', collect([
            $this->linea('producto', 2, 50, 0, 21),      // 100 € al 21 %
            $this->linea('libre', 1, 40, 0, 10),         // 40 € al 10 %
            $this->linea('observacion', 0, 0, 0, 0),     // no cuenta
        ]));

        $totales = $presupuesto->calcularTotales();

        $this->assertEquals(['21' => 100, '10' => 40], $totales['bases_por_iva']);
        $this->assertSame(140.0, $totales['base']);
        $this->assertSame(25.0, $totales['cuota_iva']);   // 21 + 4
        $this->assertSame(165.0, $totales['total']);
    }
}

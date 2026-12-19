<?php

namespace App\Http\Controllers;

use App\Excel\HojaExcel;
use App\Models\Movimiento;
use App\Models\Producto;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

// EXPORTAR A EXCEL: el inventario y los movimientos. Solo descargan un archivo, no cambian nada.
class ExportarController extends Controller
{
    // GET /productos/exportar -> todos los productos con su stock y lo que vale.
    // El administrador lo recibe con proveedor y precio de compra. Un empleado no puede ver
    // esos datos: su Excel no tiene esas columnas y el valor del stock va a precio de venta.
    public function inventario()
    {
        $productos = Producto::with(['categoria', 'proveedor'])->orderBy('codigo')->get();
        $conCoste = auth()->user()->esAdmin();

        // COLUMNAS: la letra de cada una cambia según quién descarga el Excel
        if ($conCoste) {
            $titulos = ['Código', 'Producto', 'Categoría', 'Proveedor', 'Stock', 'Stock mínimo',
                        'Precio compra', 'Precio venta', 'Valor del stock', 'Aviso'];
            // A Código, B Producto, C Categoría, D Proveedor, E Stock, F Mínimo, G Compra, H Venta, I Valor, J Aviso
            [$cStock, $cMinimo, $cPrecioValor, $cPrimerPrecio, $cValor, $cAviso] = ['E', 'F', 'G', 'G', 'I', 'J'];
        } else {
            $titulos = ['Código', 'Producto', 'Categoría', 'Stock', 'Stock mínimo',
                        'Precio venta', 'Valor del stock (PVP)', 'Aviso'];
            // A Código, B Producto, C Categoría, D Stock, E Mínimo, F Venta, G Valor, H Aviso
            [$cStock, $cMinimo, $cPrecioValor, $cPrimerPrecio, $cValor, $cAviso] = ['D', 'E', 'F', 'F', 'G', 'H'];
        }

        $libro = new Spreadsheet();
        $libro->getProperties()->setCreator('StockPyme')->setTitle('Inventario');
        $hoja = $libro->getActiveSheet();
        $hoja->setTitle('Inventario');

        // Una fila por producto, empezando en la 2 (la 1 es la de los títulos)
        $fila = 2;
        foreach ($productos as $pro) {
            // El código va como TEXTO: si no, un código como "0012" se convertiría en el número 12
            $hoja->setCellValueExplicit('A' . $fila, $pro->codigo, DataType::TYPE_STRING);
            $hoja->setCellValue('B' . $fila, $pro->nombre);
            $hoja->setCellValue('C' . $fila, $pro->categoria?->nombre ?? '');
            if ($conCoste) {
                $hoja->setCellValue('D' . $fila, $pro->proveedor?->nombre ?? '');
                $hoja->setCellValue('G' . $fila, (float) $pro->precio_compra);
                $hoja->setCellValue('H' . $fila, (float) $pro->precio_venta);
            } else {
                $hoja->setCellValue('F' . $fila, (float) $pro->precio_venta);
            }
            $hoja->setCellValue($cStock . $fila, $pro->stock);
            $hoja->setCellValue($cMinimo . $fila, $pro->stock_minimo);
            // Valor del stock como FÓRMULA de Excel: si cambias el stock o el precio en el Excel, se recalcula
            $hoja->setCellValue($cValor . $fila, '=' . $cStock . $fila . '*' . $cPrecioValor . $fila);

            // Aviso en rojo para los que no tienen stock o están por debajo del mínimo
            $aviso = $pro->stock <= 0 ? 'Sin stock' : ($pro->estaBajoMinimo() ? 'Bajo mínimo' : '');
            $hoja->setCellValue($cAviso . $fila, $aviso);
            if ($aviso != '') {
                $hoja->getStyle($cAviso . $fila)->getFont()->setBold(true)->getColor()->setRGB('B91C1C');
            }
            $fila++;
        }
        $ultimaFila = $fila - 1;

        // Fila de TOTAL con fórmulas SUMA (en el archivo se ve como =SUMA si Excel está en español)
        if ($ultimaFila >= 2) {
            $hoja->setCellValue('A' . $fila, 'TOTAL');
            $hoja->setCellValue($cStock . $fila, "=SUM({$cStock}2:{$cStock}{$ultimaFila})");
            $hoja->setCellValue($cValor . $fila, "=SUM({$cValor}2:{$cValor}{$ultimaFila})");
            $hoja->getStyle('A' . $fila . ':' . $cAviso . $fila)->getFont()->setBold(true);
            $hoja->getStyle('A' . $fila . ':' . $cAviso . $fila)->getBorders()->getTop()->setBorderStyle('thin');
        }

        // Formato de euros en precios y valor (hasta la fila del total incluida)
        $hoja->getStyle($cPrimerPrecio . '2:' . $cValor . $fila)->getNumberFormat()->setFormatCode(HojaExcel::FORMATO_EUROS);
        HojaExcel::prepararCabecera($hoja, $titulos, $ultimaFila);

        return HojaExcel::descargar($libro, 'inventario_' . date('Y-m-d') . '.xlsx');
    }

    // GET /movimientos/exportar?desde=2026-01-01&hasta=2026-12-31[&buscar=...&categoria=...]
    // Con los mismos filtros que la pantalla de Movimientos, pero TODOS (sin límite) y del más antiguo al más nuevo
    public function movimientos(Request $request)
    {
        $filtros = MovimientoController::leerFiltros($request);
        if (count($filtros['errores']) > 0) {
            return redirect()->route('movimientos.index')->withErrors($filtros['errores']);
        }

        $movimientos = Movimiento::with(['producto', 'usuario'])
            ->filtrar($filtros)
            ->orderBy('fecha')
            ->orderBy('id_movimiento')
            ->get();
        if ($movimientos->isEmpty()) {
            return redirect()->route('movimientos.index')->withErrors(['No hay movimientos con esos filtros: no hay nada que exportar.']);
        }

        $libro = new Spreadsheet();
        $libro->getProperties()->setCreator('StockPyme')->setTitle('Movimientos');
        $hoja = $libro->getActiveSheet();
        $hoja->setTitle('Movimientos');

        $fila = 2;
        foreach ($movimientos as $mov) {
            // La fecha se guarda como fecha de Excel (un número) para poder ordenar y filtrar por ella
            $hoja->setCellValue('A' . $fila, Date::PHPToExcel($mov->fecha));
            $hoja->setCellValue('B' . $fila, $mov->tipo == 'entrada' ? 'Entrada' : 'Salida');
            $hoja->setCellValueExplicit('C' . $fila, $mov->producto->codigo, DataType::TYPE_STRING);
            $hoja->setCellValue('D' . $fila, $mov->producto->nombre);
            // Las salidas en negativo: así la suma de la columna es lo que ha cambiado el stock
            $hoja->setCellValue('E' . $fila, $mov->tipo == 'entrada' ? $mov->cantidad : -$mov->cantidad);
            $hoja->setCellValue('F' . $fila, $mov->usuario?->nombre ?? '');
            $hoja->setCellValue('G' . $fila, $mov->observaciones ?? '');
            $fila++;
        }
        $ultimaFila = $fila - 1;

        $hoja->getStyle('A2:A' . $ultimaFila)->getNumberFormat()->setFormatCode('dd/mm/yyyy hh:mm');
        $hoja->getStyle('E2:E' . $ultimaFila)->getNumberFormat()->setFormatCode('+0;-0;0');   // +10 y -3

        // Resumen debajo, con fórmulas: SUMAR.SI suma solo las celdas que cumplen la condición
        $fila++;
        $hoja->setCellValue('D' . $fila, 'Total entradas');
        $hoja->setCellValue('E' . $fila, '=SUMIF(E2:E' . $ultimaFila . ',">0")');
        $fila++;
        $hoja->setCellValue('D' . $fila, 'Total salidas');
        $hoja->setCellValue('E' . $fila, '=-SUMIF(E2:E' . $ultimaFila . ',"<0")');
        $hoja->getStyle('D' . ($fila - 1) . ':E' . $fila)->getFont()->setBold(true);

        HojaExcel::prepararCabecera($hoja, ['Fecha', 'Tipo', 'Código', 'Producto', 'Unidades', 'Usuario', 'Observaciones'], $ultimaFila);

        // Nombre del archivo con el periodo: movimientos_2026-01-01_a_2026-12-19.xlsx
        $periodo = ($filtros['desde'] ?: 'inicio') . '_a_' . ($filtros['hasta'] ?: date('Y-m-d'));
        return HojaExcel::descargar($libro, 'movimientos_' . $periodo . '.xlsx');
    }
}

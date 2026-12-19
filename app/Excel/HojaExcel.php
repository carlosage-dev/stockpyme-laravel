<?php

namespace App\Excel;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

// AYUDAS PARA EXPORTAR A EXCEL con PhpSpreadsheet (la misma librería que usa el importador).
// Las usa ExportarController.
class HojaExcel
{
    // Formato de los importes: 1.234,50 € (Excel pone el punto y la coma según el idioma del ordenador)
    const FORMATO_EUROS = '#,##0.00 "€"';

    // Escribe los títulos en la fila 1 (negrita y fondo gris), deja esa fila fija al bajar
    // y pone el filtro de Excel (las flechitas de cada columna) sobre toda la tabla.
    // $ultimaFila: la última fila con datos (para saber hasta dónde llega el filtro)
    public static function prepararCabecera(Worksheet $hoja, array $titulos, int $ultimaFila): void
    {
        $hoja->fromArray($titulos, null, 'A1');

        // Letra de la última columna: la 1 es A, la 2 es B... (chr(65) es "A")
        $ultimaColumna = chr(64 + count($titulos));

        $cabecera = $hoja->getStyle('A1:' . $ultimaColumna . '1');
        $cabecera->getFont()->setBold(true);
        $cabecera->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('E3E7ED');

        $hoja->freezePane('A2');                                             // la fila 1 no se mueve al bajar
        $hoja->setAutoFilter('A1:' . $ultimaColumna . max(1, $ultimaFila));   // filtros en los títulos

        // Cada columna, del ancho de lo que tiene dentro
        for ($i = 1; $i <= count($titulos); $i++) {
            $hoja->getColumnDimension(chr(64 + $i))->setAutoSize(true);
        }
    }

    // Respuesta que el navegador guarda como archivo .xlsx (no lo abre como página).
    // streamDownload: Laravel pone las cabeceras de descarga y lo que escribimos va directo a la respuesta
    public static function descargar(Spreadsheet $libro, string $nombreArchivo)
    {
        return response()->streamDownload(function () use ($libro) {
            (new Xlsx($libro))->save('php://output');
        }, $nombreArchivo, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
}

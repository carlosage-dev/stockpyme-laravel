<?php

namespace App\Documentos;

use Barryvdh\DomPDF\Facade\Pdf as DomPdf;
use Illuminate\Database\Eloquent\Model;

// PDF de un presupuesto, de un pedido de cliente o de un pedido a proveedor (y en la fase 5, de una factura).
// Usa el paquete barryvdh/laravel-dompdf: convierte en PDF una vista Blade normal
// (resources/views/pdf/documento.blade.php).
class Pdf
{
    //   $tipo: "presupuesto", "pedido" o "compra" (pedido a proveedor)
    //   $descargar: true = se descarga, false = se abre en el navegador
    public static function documento(string $tipo, Model $documento, bool $descargar)
    {
        $documento->load('lineas');

        $pdf = DomPdf::loadView('pdf.documento', [
            'tipo' => $tipo,
            'doc' => $documento,
            'totales' => $documento->calcularTotales(),
            'logo' => self::logo(),
        ])->setPaper('a4', 'portrait')
          // Mete en el PDF solo las letras que se usan (sin esto, cada PDF pesaría 1,5 MB por las fuentes)
          ->setOption('isFontSubsettingEnabled', true);

        // NÚMERO DE PÁGINA en el pie de todas las páginas. Se escribe después de render(),
        // cuando ya se sabe cuántas páginas hay. Medidas en puntos: un A4 mide 595 x 842
        $pdf->render();
        $dompdf = $pdf->getDomPDF();
        $fuente = $dompdf->getFontMetrics()->getFont('DejaVu Sans');
        $dompdf->getCanvas()->page_text(500, 797, 'Página {PAGE_NUM} de {PAGE_COUNT}', $fuente, 7.5, [0.45, 0.45, 0.45]);

        return $descargar ? $pdf->download($documento->nombrePdf()) : $pdf->stream($documento->nombrePdf());
    }

    // El logo va DENTRO del HTML en base64 ("data:image/png;base64,iVBOR..."):
    // así Dompdf no tiene que abrir ningún archivo del disco.
    private static function logo(): string
    {
        $archivo = config('empresa.logo');
        if (!is_file($archivo)) {
            return '';
        }
        return 'data:' . getimagesize($archivo)['mime'] . ';base64,' . base64_encode(file_get_contents($archivo));
    }
}

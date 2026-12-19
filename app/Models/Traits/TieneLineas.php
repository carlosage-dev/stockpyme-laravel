<?php

namespace App\Models\Traits;

// TRAIT: código que comparten varias clases sin heredar de la misma.
// Lo usan los documentos con líneas: Presupuesto, PedidoCliente, PedidoProveedor y Factura.
trait TieneLineas
{
    // Base, IVA y total del documento.
    // El IVA se calcula por cada tipo (21 %, 10 %, 4 %) sobre la suma de su base, como en una factura de verdad.
    public function calcularTotales(): array
    {
        $basesPorIva = [];
        foreach ($this->lineas as $linea) {
            if ($linea->tipo === 'observacion') {
                continue;                                 // las notas no tienen importe
            }
            $iva = (string) (float) $linea->iva;          // "21", "10", "4"
            $basesPorIva[$iva] = ($basesPorIva[$iva] ?? 0) + $linea->importe();
        }

        $base = 0;
        $cuotaIva = 0;
        foreach ($basesPorIva as $iva => $baseDeEseIva) {
            $base += $baseDeEseIva;
            $cuotaIva += round($baseDeEseIva * $iva / 100, 2);
        }

        return [
            'bases_por_iva' => $basesPorIva,
            'base' => round($base, 2),
            'cuota_iva' => round($cuotaIva, 2),
            'total' => round($base + $cuotaIva, 2),
        ];
    }
}

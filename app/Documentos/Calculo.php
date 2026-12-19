<?php

namespace App\Documentos;

// CÁLCULOS de los documentos con líneas (presupuestos, pedidos y facturas).
// Sirven igual para las líneas guardadas en la BD (modelos de Eloquent) que para las del
// borrador del editor (arrays): las dos se leen con $linea['cantidad'], porque los modelos
// de Eloquent también dejan leer sus columnas así.
class Calculo
{
    // Importe sin IVA de una línea: cantidad x precio, menos el descuento, redondeado a 2 decimales.
    // Si algo no es un número (el usuario aún lo está escribiendo en el editor), cuenta como 0.
    public static function importe($linea): float
    {
        if ($linea['tipo'] == 'observacion' || !is_numeric($linea['cantidad']) || !is_numeric($linea['precio_unitario'])) {
            return 0;
        }
        $descuento = is_numeric($linea['descuento']) ? $linea['descuento'] : 0;
        return round($linea['cantidad'] * $linea['precio_unitario'] * (1 - $descuento / 100), 2);
    }

    // Totales del documento. El IVA se calcula por cada tipo (21 %, 10 %, 4 %) sobre la suma
    // de su base, como en una factura de verdad. Devuelve, por ejemplo:
    //   ['bases_por_iva' => ['21' => 100], 'ivas' => ['21' => 21], 'base' => 100, 'cuota_iva' => 21, 'total' => 121]
    public static function totales(iterable $lineas): array
    {
        $basesPorIva = [];
        foreach ($lineas as $linea) {
            if ($linea['tipo'] == 'observacion') {
                continue;                                   // las notas no tienen importe
            }
            $iva = (string) (float) $linea['iva'];          // "21.00" y 21 -> "21"
            $basesPorIva[$iva] = ($basesPorIva[$iva] ?? 0) + self::importe($linea);
        }

        $base = 0;
        $ivas = [];
        foreach ($basesPorIva as $iva => $baseDeEseIva) {
            $base += $baseDeEseIva;
            $ivas[$iva] = round($baseDeEseIva * $iva / 100, 2);
        }

        return [
            'bases_por_iva' => $basesPorIva,
            'ivas' => $ivas,
            'base' => round($base, 2),
            'cuota_iva' => round(array_sum($ivas), 2),
            'total' => round($base + array_sum($ivas), 2),
        ];
    }
}

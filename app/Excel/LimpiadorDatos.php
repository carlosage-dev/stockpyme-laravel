<?php

namespace App\Excel;

/*
 * LIMPIADOR DE DATOS
 * Funciones para arreglar los valores "sucios" que vienen de un Excel.
 * Todas son static: no hace falta crear un objeto, se usan así:
 *     LimpiadorDatos::limpiarPrecio("38,50 €")   // devuelve 38.5
 * Si un valor no se puede arreglar, devuelven null.
 */
class LimpiadorDatos
{
    // Quita espacios al principio y al final, y deja un solo espacio entre palabras
    // "  Cable   unipolar " -> "Cable unipolar"
    public static function limpiarTexto($valor): string
    {
        if ($valor === null) {
            return "";
        }
        $texto = trim((string) $valor);
        $texto = preg_replace('/\s+/', ' ', $texto);
        return $texto;
    }

    // Código de producto: sin espacios y en mayúsculas
    // " cab-003 " -> "CAB-003"
    public static function limpiarCodigo($valor): string
    {
        $codigo = self::limpiarTexto($valor);
        $codigo = str_replace(' ', '', $codigo);
        return strtoupper($codigo);
    }

    // Categoría: primera letra en mayúscula y el resto en minúscula
    // "ILUMINACIÓN" -> "Iluminación"     "cableado" -> "Cableado"
    public static function limpiarCategoria($valor): string
    {
        $categoria = self::limpiarTexto($valor);
        if ($categoria == "") {
            return "";
        }
        $categoria = mb_strtolower($categoria);
        return mb_strtoupper(mb_substr($categoria, 0, 1)) . mb_substr($categoria, 1);
    }

    // Precio: acepta "38,50 €", "55 €", "9.80", "1.234,50", 12.5...
    // Devuelve un número decimal, o null si no es un precio válido
    public static function limpiarPrecio($valor): ?float
    {
        // Si Excel ya nos da un número, solo comprobamos que no sea negativo
        if (is_int($valor) || is_float($valor)) {
            return $valor >= 0 ? round($valor, 2) : null;
        }

        $texto = self::limpiarTexto($valor);
        $texto = str_replace(['€', 'EUR', 'eur', ' '], '', $texto);

        if ($texto == "") {
            return null;
        }

        // Si tiene punto Y coma, el punto es de miles: "1.234,50" -> "1234,50"
        if (str_contains($texto, '.') && str_contains($texto, ',')) {
            $texto = str_replace('.', '', $texto);
        }

        // La coma decimal española pasa a punto: "38,50" -> "38.50"
        $texto = str_replace(',', '.', $texto);

        if (!is_numeric($texto) || $texto < 0) {
            return null;
        }

        return round((float) $texto, 2);
    }

    // Cantidad entera (stock, stock mínimo): acepta 12, "12", "7 uds", "7 unidades"
    // Devuelve un entero >= 0, o null si no es válido ("-4", "cuarenta", "2.5"...)
    public static function limpiarEntero($valor): ?int
    {
        if (is_int($valor)) {
            return $valor >= 0 ? $valor : null;
        }

        // Excel a veces guarda 7 como 7.0
        if (is_float($valor)) {
            return ($valor >= 0 && $valor == floor($valor)) ? (int) $valor : null;
        }

        $texto = mb_strtolower(self::limpiarTexto($valor));
        $texto = str_replace(['unidades', 'uds', 'ud', 'u.', ' '], '', $texto);

        if (!ctype_digit($texto)) {
            return null;
        }

        return (int) $texto;
    }

    // Devuelve true si todas las celdas de la fila están vacías
    public static function esFilaVacia(array $fila): bool
    {
        foreach ($fila as $celda) {
            if (self::limpiarTexto($celda) != "") {
                return false;
            }
        }
        return true;
    }

}

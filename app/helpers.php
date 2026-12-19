<?php

// FUNCIONES DE AYUDA que se pueden usar en cualquier sitio (controladores y vistas).
// Se cargan solas porque están en "autoload" > "files" de composer.json.

// 1234.5 -> "1.234,50 €"
function euros($importe): string
{
    return number_format((float) $importe, 2, ',', '.') . ' €';
}

// Número sin decimales que sobran: 3.00 -> "3", 2.50 -> "2,5"
function cantidad($numero): string
{
    $texto = number_format((float) $numero, 2, ',', '.');
    return rtrim(rtrim($texto, '0'), ',');
}

// Escapa un texto para el HTML y marca con <mark> lo que coincide con la búsqueda.
// En Blade se pinta con {!! !!} (sin escapar otra vez), porque el escape ya lo hace esta función:
//   {!! resaltar($producto->nombre, $buscar) !!}
// resaltar("Panel LED 60x60", "led")  ->  "Panel <mark>LED</mark> 60x60"
function resaltar($texto, ?string $busqueda): string
{
    $texto = e((string) $texto);
    if ($busqueda === null || $busqueda === '') {
        return $texto;
    }
    $patron = '/' . preg_quote(e($busqueda), '/') . '/iu';
    return preg_replace($patron, '<mark>$0</mark>', $texto);
}

// Las sugerencias de producto (datalist) tienen la forma "CÓDIGO | Nombre (stock: N)".
// Devuelve solo el código, que es lo que va antes de la barra.
// Si no hay barra (la persona escribió a mano), devuelve el texto tal cual.
// codigoDeSugerencia("CAB-001 | Cable flexible (stock: 12)")  ->  "CAB-001"
function codigoDeSugerencia(?string $texto): string
{
    $partes = explode('|', (string) $texto);
    return trim($partes[0]);
}

// Deja el NIF/CIF en mayúsculas y sin espacios, guiones ni puntos
//   limpiarNif(" 12.345.678-z ")  ->  "12345678Z"
function limpiarNif(?string $nif): string
{
    return mb_strtoupper(str_replace([' ', '-', '.'], '', (string) $nif));
}

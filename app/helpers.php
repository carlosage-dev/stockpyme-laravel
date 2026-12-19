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

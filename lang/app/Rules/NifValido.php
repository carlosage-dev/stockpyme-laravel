<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

// REGLA DE VALIDACIÓN propia: se usa como cualquier otra regla de Laravel
//   'nif' => ['nullable', new NifValido()]
// Comprueba si un NIF (DNI o NIE) o un CIF tiene un formato válido:
//   DNI: 8 números + letra de control           12345678Z
//   NIE: X, Y o Z + 7 números + letra de control X1234567L
//   CIF: letra de empresa + 7 números + control  B12345678
class NifValido implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (!self::comprobar((string) $value)) {
            $fail("El NIF/CIF $value no es válido (revisa los números y la letra).");
        }
    }

    // También se puede usar sin validar un formulario:  NifValido::comprobar('12345678Z') -> true
    public static function comprobar(string $nif): bool
    {
        $letras = 'TRWAGMYFPDXBNJZSQVHLCKE';

        // DNI o NIE: la letra final se calcula con el número módulo 23
        if (preg_match('/^[XYZ]?[0-9]{7,8}[A-Z]$/', $nif)) {
            // En el NIE, la X vale 0, la Y vale 1 y la Z vale 2
            $numero = str_replace(['X', 'Y', 'Z'], ['0', '1', '2'], substr($nif, 0, -1));
            if (strlen($numero) != 8) {
                return false;
            }
            return substr($nif, -1) == $letras[$numero % 23];
        }

        // CIF: de momento solo se comprueba el formato
        return preg_match('/^[ABCDEFGHJNPQRSUVW][0-9]{7}[0-9A-J]$/', $nif) == 1;
    }
}

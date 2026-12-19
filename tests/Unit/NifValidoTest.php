<?php

namespace Tests\Unit;

use App\Rules\NifValido;
use PHPUnit\Framework\TestCase;

// La letra de control de los DNI, NIE y CIF (App\Rules\NifValido)
class NifValidoTest extends TestCase
{
    public function test_acepta_nif_nie_y_cif_correctos(): void
    {
        $this->assertTrue(NifValido::comprobar('12345678Z'));      // DNI
        $this->assertTrue(NifValido::comprobar('X1234567L'));      // NIE
        $this->assertTrue(NifValido::comprobar('B12345678'));      // CIF de una S.L.
    }

    public function test_rechaza_letras_o_formatos_incorrectos(): void
    {
        $this->assertFalse(NifValido::comprobar('12345678A'));     // la letra no es la que toca
        $this->assertFalse(NifValido::comprobar('1234567Z'));      // le falta un número
        $this->assertFalse(NifValido::comprobar('hola'));
    }

    public function test_limpiar_nif_quita_espacios_guiones_y_puntos(): void
    {
        $this->assertSame('12345678Z', limpiarNif(' 12.345.678-z '));
    }
}

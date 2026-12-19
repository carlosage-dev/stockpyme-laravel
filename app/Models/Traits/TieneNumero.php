<?php

namespace App\Models\Traits;

// NUMERACIÓN de los documentos: PTTO-0001/2026, PED-0001/2026...
// La secuencia empieza en 1 cada año. Cada modelo dice su prefijo con la constante PREFIJO.
trait TieneNumero
{
    // Siguiente número de un año. Devuelve [secuencia, numero]:   Presupuesto::siguienteNumero(2026) -> [3, 'PTTO-0003/2026']
    // Se usa DENTRO de una transacción: lockForUpdate() bloquea las filas de ese año hasta que
    // termine, así dos personas que guardan a la vez no se llevan el mismo número.
    public static function siguienteNumero(int $anio): array
    {
        $secuencia = static::where('anio', $anio)->lockForUpdate()->max('secuencia') + 1;
        // %04d = número con 4 cifras rellenando con ceros: 3 -> 0003
        return [$secuencia, sprintf('%s-%04d/%d', static::PREFIJO, $secuencia, $anio)];
    }

    // Nombre del archivo PDF: PTTO-0001/2026 -> PTTO-0001-2026.pdf (la barra no vale en un nombre de archivo)
    public function nombrePdf(): string
    {
        return str_replace('/', '-', $this->numero) . '.pdf';
    }
}

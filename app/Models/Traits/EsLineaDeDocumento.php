<?php

namespace App\Models\Traits;

// Lo usan las líneas de los documentos (presupuesto, pedidos y factura)
trait EsLineaDeDocumento
{
    // Importe sin IVA: cantidad x precio - descuento, redondeado a 2 decimales
    public function importe(): float
    {
        if ($this->tipo === 'observacion') {
            return 0;
        }
        return round($this->cantidad * $this->precio_unitario * (1 - $this->descuento / 100), 2);
    }
}

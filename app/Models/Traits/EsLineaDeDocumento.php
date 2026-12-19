<?php

namespace App\Models\Traits;

use App\Documentos\Calculo;

// Lo usan las líneas de los documentos (presupuesto, pedidos y factura)
trait EsLineaDeDocumento
{
    // Importe sin IVA: cantidad x precio - descuento, redondeado a 2 decimales (ver App\Documentos\Calculo)
    public function importe(): float
    {
        return Calculo::importe($this);
    }
}

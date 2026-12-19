<?php

namespace App\Models\Traits;

use App\Documentos\Calculo;

// TRAIT: código que comparten varias clases sin heredar de la misma.
// Lo usan los documentos con líneas: Presupuesto, PedidoCliente, PedidoProveedor y Factura.
trait TieneLineas
{
    // Base, IVA (separado por tipos) y total del documento (ver App\Documentos\Calculo)
    public function calcularTotales(): array
    {
        return Calculo::totales($this->lineas);
    }
}

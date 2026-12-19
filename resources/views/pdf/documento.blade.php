{{--
    PLANTILLA DEL PDF de presupuestos, pedidos, pedidos a proveedor y facturas. La convierte en PDF App\Documentos\Pdf (con Dompdf).
    Necesita: $tipo ("presupuesto", "pedido", "compra" o "factura"),
              $doc (Presupuesto, PedidoCliente, PedidoProveedor o Factura, con sus líneas), $totales y $logo

    OJO: Dompdf entiende CSS sencillo (como el de hace unos años): nada de flex ni grid.
    Por eso todo se coloca con TABLAS, y los estilos van aquí dentro (no lee estilos.css).
--}}
@php
    $esPresupuesto = ($tipo == 'presupuesto');
    $esCompra = ($tipo == 'compra');       // pedido a proveedor: en la caja va el proveedor en vez del cliente
    $esFactura = ($tipo == 'factura');     // factura: desglose del IVA, vencimiento y forma de pago
    $titulos = ['presupuesto' => 'PRESUPUESTO', 'pedido' => 'PEDIDO', 'compra' => 'PEDIDO DE COMPRA', 'factura' => 'FACTURA'];
    $tituloDatos = 'Datos del pedido';
    if ($esPresupuesto) {
        $tituloDatos = 'Datos del presupuesto';
    }
    if ($esFactura) {
        $tituloDatos = 'Datos de la factura';
    }
    $empresa = config('empresa');          // config/empresa.php: los datos de la empresa que sale en el PDF
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>{{ $doc->numero }}</title>
<style>
    /* Márgenes del papel: arriba, derecha, abajo, izquierda */
    @page { margin: 15mm 15mm 22mm 15mm; }
    body { font-family: "DejaVu Sans", sans-serif; font-size: 9pt; color: #222; }
    table { width: 100%; border-collapse: collapse; }
    td, th { vertical-align: top; }
    .numero { text-align: right; white-space: nowrap; }

    /* Cabecera: logo + empresa a la izquierda, tipo y número a la derecha */
    .cabecera td { padding: 0; }
    .logo { width: 62px; }
    .logo img { width: 52px; height: 52px; }
    .empresa-nombre { font-size: 12.5pt; font-weight: bold; color: #1f3a5f; }
    .empresa-datos { font-size: 8pt; color: #555; line-height: 1.45; }
    .tipo-documento { text-align: right; }
    .tipo-documento .titulo { font-size: 18pt; font-weight: bold; color: #1f3a5f; letter-spacing: 1px; }
    .tipo-documento .num { font-size: 11pt; font-weight: bold; }
    .linea-azul { border-bottom: 2pt solid #1f3a5f; margin: 10px 0 14px; }

    /* Cajas de cliente y de datos del documento */
    .cajas td.caja { width: 50%; border: 0.75pt solid #d5dde6; background: #f6f8fa; padding: 8px 10px; }
    .cajas td.hueco { width: 12px; }
    .caja h4 { margin: 0 0 4px; font-size: 7.5pt; color: #666; text-transform: uppercase; letter-spacing: 0.5px; }
    .caja .nombre { font-size: 10pt; font-weight: bold; }
    .datos td { padding: 1.5px 0; }
    .datos td.etiqueta { color: #666; width: 45%; }

    /* Líneas del documento */
    .lineas { margin-top: 16px; }
    .lineas th { background: #1f3a5f; color: white; font-weight: bold; font-size: 8pt; padding: 6px 5px; text-align: left; }
    .lineas th.numero { text-align: right; }
    .lineas td { padding: 5px; border-bottom: 0.5pt solid #e2e8f0; }
    .lineas tr { page-break-inside: avoid; }      /* que una fila no se parta entre dos páginas */
    .lineas .codigo { font-family: "DejaVu Sans Mono", monospace; font-size: 8pt; white-space: nowrap; }
    .lineas tr.observacion td { background: #fff8e1; font-style: italic; color: #6b5800; }

    /* Totales a la derecha */
    .totales { width: 42%; margin: 12px 0 0 58%; }
    .totales td { padding: 4px 6px; }
    .totales tr.total td { font-size: 12pt; font-weight: bold; color: #1f3a5f; border-top: 1.5pt solid #1f3a5f; }

    /* Condiciones y firma */
    .condiciones { margin-top: 18px; padding: 8px 10px; background: #f6f8fa; border-left: 3pt solid #1f3a5f; }
    .condiciones h4 { margin: 0 0 4px; font-size: 7.5pt; color: #666; text-transform: uppercase; }
    .firma { margin-top: 30px; page-break-inside: avoid; }
    .firma td { width: 50%; padding-right: 20px; font-size: 8pt; color: #555; }
    .firma .raya { border-bottom: 0.75pt solid #999; height: 45px; }

    /* Factura: desglose del IVA (a la izquierda de los totales) y forma de pago */
    .bloque-final { margin-top: 12px; }
    .bloque-final td.izquierda { width: 55%; padding-right: 16px; }
    .desglose th { background: #eef2f6; color: #444; font-size: 7.5pt; padding: 4px 5px; text-align: left; }
    .desglose th.numero { text-align: right; }
    .desglose td { padding: 4px 5px; border-bottom: 0.5pt solid #e2e8f0; }
    .bloque-final .totales { width: 100%; margin: 0; }
    .pago { margin-top: 10px; padding: 8px 10px; border: 0.75pt solid #d5dde6; }
    .pago h4 { margin: 0 0 4px; font-size: 7.5pt; color: #666; text-transform: uppercase; }

    /* Pie fijo: se repite en todas las páginas (bottom negativo = dentro del margen de abajo) */
    #pie { position: fixed; bottom: -14mm; left: 0; right: 0; height: 8mm; font-size: 7.5pt; color: #777;
           border-top: 0.5pt solid #ccc; padding-top: 2mm; }
</style>
</head>
<body>

{{-- PIE (va primero para que Dompdf lo ponga en todas las páginas) --}}
<div id="pie">
    {{ $empresa['nombre'] }} · CIF {{ $empresa['nif'] }} · {{ $doc->numero }}
</div>

{{-- CABECERA --}}
<table class="cabecera">
    <tr>
        @if ($logo != '')
            <td class="logo"><img src="{{ $logo }}" alt="Logo"></td>
        @endif
        <td>
            <div class="empresa-nombre">{{ $empresa['nombre'] }}</div>
            <div class="empresa-datos">
                CIF {{ $empresa['nif'] }} · {{ $empresa['direccion'] }}<br>
                Tel. {{ $empresa['telefono'] }} · {{ $empresa['email'] }}
            </div>
        </td>
        <td class="tipo-documento">
            <div class="titulo">{{ $titulos[$tipo] }}</div>
            <div class="num">{{ $doc->numero }}</div>
        </td>
    </tr>
</table>
<div class="linea-azul"></div>

{{-- CLIENTE Y DATOS DEL DOCUMENTO --}}
<table class="cajas">
    <tr>
        <td class="caja">
            @if ($esCompra)
                <h4>Proveedor</h4>
                <div class="nombre">{{ $doc->proveedor->nombre }}</div>
                CIF: {{ $doc->proveedor->cif }}<br>
                @if ($doc->proveedor->contacto)
                    A la atención de: {{ $doc->proveedor->contacto }}<br>
                @endif
                @if ($doc->proveedor->direccion)
                    {{ $doc->proveedor->direccion }}<br>
                @endif
                @if ($doc->proveedor->telefono)
                    Tel. {{ $doc->proveedor->telefono }}<br>
                @endif
                {{ $doc->proveedor->email }}
            @else
                <h4>Cliente</h4>
                <div class="nombre">{{ $doc->cliente_nombre }}</div>
                @if ($doc->cliente_nif)
                    NIF/CIF: {{ $doc->cliente_nif }}<br>
                @endif
                @if ($doc->cliente_direccion)
                    {{ $doc->cliente_direccion }}<br>
                @endif
                @if ($doc->cliente_telefono)
                    Tel. {{ $doc->cliente_telefono }}<br>
                @endif
                {{ $doc->cliente_email }}
            @endif
        </td>
        <td class="hueco"></td>
        <td class="caja">
            <h4>{{ $tituloDatos }}</h4>
            <table class="datos">
                <tr>
                    <td class="etiqueta">Número</td>
                    <td><strong>{{ $doc->numero }}</strong></td>
                </tr>
                <tr>
                    <td class="etiqueta">Fecha</td>
                    <td>{{ $doc->fecha->format('d/m/Y') }}</td>
                </tr>
                @if ($esPresupuesto)
                    <tr>
                        <td class="etiqueta">Válido hasta</td>
                        <td>{{ $doc->fechaValidez()->format('d/m/Y') }} ({{ $doc->validez_dias }} días)</td>
                    </tr>
                @elseif ($esFactura)
                    <tr>
                        <td class="etiqueta">Vencimiento</td>
                        <td>{{ $doc->vencimiento->format('d/m/Y') }}</td>
                    </tr>
                    <tr>
                        <td class="etiqueta">Su pedido</td>
                        <td>{{ $doc->pedido->numero }}</td>
                    </tr>
                @elseif (!$esCompra && $doc->vieneDePresupuesto())
                    <tr>
                        <td class="etiqueta">Su presupuesto</td>
                        <td>{{ $doc->presupuesto->numero }}</td>
                    </tr>
                @endif
            </table>
        </td>
    </tr>
</table>

{{-- LÍNEAS: el thead se repite arriba en cada página si el documento ocupa varias --}}
<table class="lineas">
    <thead>
        <tr>
            <th style="width: 15%">Código</th>
            <th>Descripción</th>
            <th class="numero" style="width: 9%">Cant.</th>
            <th class="numero" style="width: 13%">Precio</th>
            <th class="numero" style="width: 8%">Dto.</th>
            <th class="numero" style="width: 14%">Importe</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($doc->lineas as $linea)
            @if ($linea->tipo == 'observacion')
                <tr class="observacion">
                    <td></td>
                    <td colspan="5">{{ $linea->descripcion }}</td>
                </tr>
            @else
                <tr>
                    <td class="codigo">{{ $linea->codigo }}</td>
                    <td>{{ $linea->descripcion }}</td>
                    <td class="numero">{{ cantidad($linea->cantidad) }}</td>
                    <td class="numero">{{ euros($linea->precio_unitario) }}</td>
                    <td class="numero">{{ $linea->descuento > 0 ? cantidad($linea->descuento) . ' %' : '' }}</td>
                    <td class="numero">{{ euros($linea->importe()) }}</td>
                </tr>
            @endif
        @endforeach
    </tbody>
</table>

@if ($esFactura)
{{-- FACTURA: desglose del IVA a la izquierda (base, % y cuota de cada tipo: lo pide la ley) y totales a la derecha --}}
<table class="bloque-final">
    <tr>
        <td class="izquierda">
            <table class="desglose">
                <tr>
                    <th>Tipo de IVA</th>
                    <th class="numero">Base imponible</th>
                    <th class="numero">Cuota</th>
                </tr>
                @foreach ($totales['ivas'] as $tipoIva => $importeIva)
                    <tr>
                        <td>{{ $tipoIva }} %</td>
                        <td class="numero">{{ euros($totales['bases_por_iva'][$tipoIva]) }}</td>
                        <td class="numero">{{ euros($importeIva) }}</td>
                    </tr>
                @endforeach
            </table>
            <div class="pago">
                <h4>Forma de pago</h4>
                {{ $doc->textoFormaPago() }}, con vencimiento el {{ $doc->vencimiento->format('d/m/Y') }}.
                @if ($doc->forma_pago == 'transferencia')
                    <br>IBAN: {{ $empresa['iban'] }}
                    <br>Concepto: {{ $doc->numero }}
                @endif
            </div>
        </td>
        <td>
@endif

{{-- TOTALES --}}
<table class="totales">
    <tr>
        <td>Base imponible</td>
        <td class="numero">{{ euros($totales['base']) }}</td>
    </tr>
    @foreach ($totales['ivas'] as $tipoIva => $importeIva)
        <tr>
            <td>IVA {{ $tipoIva }} %</td>
            <td class="numero">{{ euros($importeIva) }}</td>
        </tr>
    @endforeach
    <tr class="total">
        <td>TOTAL</td>
        <td class="numero">{{ euros($totales['total']) }}</td>
    </tr>
</table>

@if ($esFactura)
        </td>
    </tr>
</table>
@endif

@if ($doc->condiciones)
    <div class="condiciones">
        <h4>Condiciones</h4>
        {!! nl2br(e($doc->condiciones)) !!}
    </div>
@endif

{{-- FIRMA: en el presupuesto, para que el cliente lo devuelva aceptado --}}
@if ($esPresupuesto)
    <table class="firma">
        <tr>
            <td>
                Conforme el cliente (firma y sello):
                <div class="raya"></div>
            </td>
            <td>
                Fecha de aceptación:
                <div class="raya"></div>
            </td>
        </tr>
    </table>
@endif

</body>
</html>

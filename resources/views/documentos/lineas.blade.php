{{-- TABLA DE LÍNEAS (solo lectura), común a presupuestos y pedidos.
     Necesita $lineas. Con ['conServido' => true] añade la columna "Servido" (en el detalle de un pedido) --}}
@php
    $conServido = $conServido ?? false;
@endphp
<table class="tabla-lineas">
    <tr>
        <th>Código</th>
        <th>Descripción</th>
        <th class="numero">Cantidad</th>
        @if ($conServido)
            <th class="numero">Servido</th>
        @endif
        <th class="numero">Precio</th>
        <th class="numero">Dto</th>
        <th class="numero">Importe</th>
    </tr>
    @foreach ($lineas as $linea)
        @if ($linea->tipo == 'observacion')
            <tr class="fila-observacion">
                <td><span class="etiqueta-observacion">Nota</span></td>
                <td colspan="{{ $conServido ? 6 : 5 }}">{{ $linea->descripcion }}</td>
            </tr>
        @else
            <tr>
                <td>
                    @if ($linea->codigo)
                        <span class="codigo">{{ $linea->codigo }}</span>
                    @else
                        <span class="etiqueta-libre">Libre</span>
                    @endif
                </td>
                <td class="texto-fuerte">{{ $linea->descripcion }}</td>
                <td class="numero">{{ cantidad($linea->cantidad) }}</td>
                @if ($conServido)
                    @if ($linea->tipo == 'producto')
                        {{-- Verde si ha salido todo, gris si todavía no ha salido nada --}}
                        <td class="numero {{ $linea->cantidad_servida == $linea->cantidad ? 'texto-verde' : ($linea->cantidad_servida == 0 ? 'texto-gris' : '') }}">
                            <b>{{ (int) $linea->cantidad_servida }}</b>
                        </td>
                    @else
                        <td class="numero texto-gris" title="Las líneas libres no salen del almacén">—</td>
                    @endif
                @endif
                <td class="numero">{{ euros($linea->precio_unitario) }}</td>
                <td class="numero texto-gris">{{ $linea->descuento > 0 ? cantidad($linea->descuento) . ' %' : '' }}</td>
                <td class="numero"><b>{{ euros($linea->importe()) }}</b></td>
            </tr>
        @endif
    @endforeach
</table>

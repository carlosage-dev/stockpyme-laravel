{{-- TOTALES DEL DOCUMENTO (los usan el editor y el detalle). Necesita $totales = App\Documentos\Calculo::totales(...) --}}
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
    <tr class="total-final">
        <td>TOTAL</td>
        <td class="numero">{{ euros($totales['total']) }}</td>
    </tr>
</table>

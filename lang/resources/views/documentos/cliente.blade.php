{{-- DATOS DEL CLIENTE de un documento (la copia que se guardó en él). Necesita $doc: el presupuesto o el pedido --}}
<div class="datos-cliente">
    <h4 class="titulo-bloque">Cliente</h4>
    <strong>
        @if ($doc->id_cliente)
            <a href="{{ route('clientes.show', $doc->id_cliente) }}">{{ $doc->cliente_nombre }}</a>
        @else
            {{ $doc->cliente_nombre }} <span class="etiqueta-libre">No registrado</span>
        @endif
    </strong><br>
    @if ($doc->cliente_nif)
        <span class="codigo">{{ $doc->cliente_nif }}</span><br>
    @endif
    @if ($doc->cliente_direccion)
        {{ $doc->cliente_direccion }}<br>
    @endif
    @if ($doc->cliente_email)
        {{ $doc->cliente_email }}<br>
    @endif
    {{ $doc->cliente_telefono }}
</div>

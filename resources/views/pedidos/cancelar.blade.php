@extends('layouts.app')

@section('titulo', 'Cancelar pedido')

@section('contenido')
<div class="titulo-pagina">
    <div>
        <p class="miga">Ventas &nbsp;/&nbsp; <a href="{{ route('pedidos.index') }}">Pedidos</a> &nbsp;/&nbsp;
           <a href="{{ route('pedidos.show', $pedido) }}">{{ $pedido->numero }}</a> &nbsp;/&nbsp; Cancelar</p>
        <h1>Cancelar pedido</h1>
    </div>
</div>

{{-- CONFIRMAR: esta página solo pregunta; se cancela al enviar el formulario (POST) --}}
<form method="POST" action="{{ route('pedidos.cancelar', $pedido) }}" class="panel panel-estrecho panel-peligro">
    @csrf

    <div class="panel-cabecera">
        <h2><x-icono nombre="prohibido" :tam="19" /> ¿Cancelar el pedido?</h2>
    </div>

    <div class="panel-cuerpo texto-confirmar">
        <p>Vas a cancelar el pedido <strong class="codigo">{{ $pedido->numero }}</strong>
           de <strong>{{ $pedido->cliente_nombre }}</strong> ({{ euros($pedido->total) }}).</p>
        <p>Todavía no ha salido nada del almacén, así que el stock no cambia. El pedido no se borra: se queda en la lista como "Cancelado" y ya no se podrá editar ni servir.</p>
        @if ($pedido->vieneDePresupuesto())
            <p>Viene del presupuesto <span class="codigo">{{ $pedido->presupuesto->numero }}</span>, que seguirá enlazado a este pedido.
               Si prefieres que el presupuesto pueda volver a pasarse a pedido, <a href="{{ route('pedidos.borrar', $pedido) }}">bórralo</a> en vez de cancelarlo.</p>
        @endif
    </div>

    <div class="panel-pie">
        <span><x-icono nombre="alerta" :tam="16" /> Esta acción no se puede deshacer.</span>
        <div class="botones">
            <a href="{{ route('pedidos.show', $pedido) }}" class="boton boton-claro">No, volver</a>
            <button type="submit" class="boton boton-peligro"><x-icono nombre="prohibido" :tam="16" /> Sí, cancelar</button>
        </div>
    </div>
</form>
@endsection

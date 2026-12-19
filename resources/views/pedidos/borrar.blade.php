@extends('layouts.app')

@section('titulo', 'Borrar pedido')

@section('contenido')
<div class="titulo-pagina">
    <div>
        <p class="miga">Ventas &nbsp;/&nbsp; <a href="{{ route('pedidos.index') }}">Pedidos</a> &nbsp;/&nbsp; Borrar</p>
        <h1>Borrar pedido</h1>
    </div>
</div>

{{-- CONFIRMAR BORRADO: esta página solo pregunta; se borra al enviar el formulario (DELETE) --}}
<form method="POST" action="{{ route('pedidos.destroy', $pedido) }}" class="panel panel-estrecho panel-peligro">
    @csrf
    @method('DELETE')

    <div class="panel-cabecera">
        <h2><x-icono nombre="borrar" :tam="19" /> ¿Seguro que quieres borrarlo?</h2>
    </div>

    <div class="panel-cuerpo texto-confirmar">
        <p>Vas a borrar el pedido <strong class="codigo">{{ $pedido->numero }}</strong>
           de <strong>{{ $pedido->cliente_nombre }}</strong> ({{ euros($pedido->total) }}).</p>
        <p>Se borrarán también todas sus líneas.</p>
        @if ($pedido->vieneDePresupuesto())
            <p>El presupuesto <strong class="codigo">{{ $pedido->presupuesto->numero }}</strong> NO se borra:
               se queda aceptado y vuelve a tener activa la opción "Enviar a pedido".</p>
        @endif
    </div>

    <div class="panel-pie">
        <span><x-icono nombre="alerta" :tam="16" /> Esta acción no se puede deshacer.</span>
        <div class="botones">
            <a href="{{ route('pedidos.show', $pedido) }}" class="boton boton-claro">Cancelar</a>
            <button type="submit" class="boton boton-peligro"><x-icono nombre="borrar" :tam="16" /> Sí, borrar</button>
        </div>
    </div>
</form>
@endsection

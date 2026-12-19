@extends('layouts.app')

@section('titulo', 'Borrar pedido a proveedor')

@section('contenido')
<div class="titulo-pagina">
    <div>
        <p class="miga">Compras &nbsp;/&nbsp; <a href="{{ route('compras.index') }}">Pedidos a proveedor</a> &nbsp;/&nbsp; Borrar</p>
        <h1>Borrar pedido a proveedor</h1>
    </div>
</div>

{{-- CONFIRMAR BORRADO: esta página solo pregunta; se borra al enviar el formulario (DELETE) --}}
<form method="POST" action="{{ route('compras.destroy', $pedido) }}" class="panel panel-estrecho panel-peligro">
    @csrf
    @method('DELETE')

    <div class="panel-cabecera">
        <h2><x-icono nombre="borrar" :tam="19" /> ¿Seguro que quieres borrarlo?</h2>
    </div>

    <div class="panel-cuerpo texto-confirmar">
        <p>Vas a borrar el borrador <strong class="codigo">{{ $pedido->numero }}</strong>
           a <strong>{{ $pedido->proveedor->nombre }}</strong> ({{ euros($pedido->total) }}).</p>
        <p>Se borrarán también todas sus líneas. Como todavía no se lo has mandado al proveedor, no hay que avisar a nadie.</p>
    </div>

    <div class="panel-pie">
        <span><x-icono nombre="alerta" :tam="16" /> Esta acción no se puede deshacer.</span>
        <div class="botones">
            <a href="{{ route('compras.show', $pedido) }}" class="boton boton-claro">Cancelar</a>
            <button type="submit" class="boton boton-peligro"><x-icono nombre="borrar" :tam="16" /> Sí, borrar</button>
        </div>
    </div>
</form>
@endsection

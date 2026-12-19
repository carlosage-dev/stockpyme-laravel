@extends('layouts.app')

@section('titulo', 'Borrar presupuesto')

@section('contenido')
<div class="titulo-pagina">
    <div>
        <p class="miga">Ventas &nbsp;/&nbsp; <a href="{{ route('presupuestos.index') }}">Presupuestos</a> &nbsp;/&nbsp; Borrar</p>
        <h1>Borrar presupuesto</h1>
    </div>
</div>

@if ($presupuesto->tienePedido())
    {{-- No se puede borrar: se explica por qué y no se enseña el botón --}}
    <section class="panel panel-estrecho">
        <div class="panel-cabecera">
            <h2><x-icono nombre="prohibido" :tam="19" /> No se puede borrar</h2>
        </div>
        <div class="panel-cuerpo texto-confirmar">
            <p><strong>{{ $presupuesto->numero }}</strong> · {{ $presupuesto->cliente_nombre }}</p>
            <p>Se ha enviado a pedido (<a href="{{ route('pedidos.show', $presupuesto->pedido) }}" class="codigo">{{ $presupuesto->pedido->numero }}</a>).
               Para borrarlo, borra antes ese pedido.</p>
        </div>
        <div class="panel-pie">
            <span></span>
            <div class="botones">
                <a href="{{ route('presupuestos.show', $presupuesto) }}" class="boton boton-claro"><x-icono nombre="volver" :tam="16" /> Volver al presupuesto</a>
            </div>
        </div>
    </section>
@else
    {{-- CONFIRMAR BORRADO: esta página solo pregunta; se borra al enviar el formulario (DELETE) --}}
    <form method="POST" action="{{ route('presupuestos.destroy', $presupuesto) }}" class="panel panel-estrecho panel-peligro">
        @csrf
        @method('DELETE')

        <div class="panel-cabecera">
            <h2><x-icono nombre="borrar" :tam="19" /> ¿Seguro que quieres borrarlo?</h2>
        </div>

        <div class="panel-cuerpo texto-confirmar">
            <p>Vas a borrar el presupuesto <strong>{{ $presupuesto->numero }}</strong> de
               <strong>{{ $presupuesto->cliente_nombre }}</strong> ({{ euros($presupuesto->total) }}) con todas sus líneas.</p>
        </div>

        <div class="panel-pie">
            <span><x-icono nombre="alerta" :tam="16" /> Esta acción no se puede deshacer.</span>
            <div class="botones">
                <a href="{{ route('presupuestos.show', $presupuesto) }}" class="boton boton-claro">Cancelar</a>
                <button type="submit" class="boton boton-peligro"><x-icono nombre="borrar" :tam="16" /> Sí, borrar</button>
            </div>
        </div>
    </form>
@endif
@endsection

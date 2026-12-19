@extends('layouts.app')

{{-- Una sola vista para las dos confirmaciones que cambian el estado sin tocar el stock:
       $esCierre = true  -> cerrar con faltas (recibido en parte: lo que falta ya no se espera)
       $esCierre = false -> cancelar (enviado: no ha llegado nada)
     El GET solo muestra la pregunta; el estado cambia al enviar el formulario (POST) --}}
@php
    $titulo = $esCierre ? 'Cerrar con faltas el pedido ' . $pedido->numero : 'Cancelar el pedido ' . $pedido->numero;
@endphp

@section('titulo', $titulo)

@section('contenido')
<div class="titulo-pagina">
    <div>
        <p class="miga">Compras &nbsp;/&nbsp; <a href="{{ route('compras.index') }}">Pedidos a proveedor</a> &nbsp;/&nbsp;
           <a href="{{ route('compras.show', $pedido) }}">{{ $pedido->numero }}</a> &nbsp;/&nbsp; {{ $esCierre ? 'Cerrar con faltas' : 'Cancelar' }}</p>
        <h1>{{ $titulo }}</h1>
    </div>
</div>

@if ($esCierre)
    <form method="POST" action="{{ route('compras.cerrar', $pedido) }}" class="panel panel-estrecho">
        @csrf
        <div class="panel-cabecera">
            <h2><x-icono nombre="archivar" :tam="19" /> ¿Cerrar el pedido con faltas?</h2>
        </div>

        <div class="panel-cuerpo texto-confirmar">
            <p>El pedido <strong class="codigo">{{ $pedido->numero }}</strong>
               a <strong>{{ $pedido->proveedor->nombre }}</strong> ha llegado solo en parte.
               Si lo cierras, <b>lo que falta ya no se espera</b>:</p>
            <ul class="lista-faltas">
                @foreach ($faltas as $linea)
                    <li>
                        <span class="codigo">{{ $linea->codigo }}</span>
                        {{ $linea->descripcion }}:
                        <b>{{ $linea->falta }} uds.</b> <span class="texto-gris">(llegaron {{ $linea->cantidad_recibida }} de {{ $linea->cantidad }})</span>
                    </li>
                @endforeach
            </ul>
            <p>Lo que ya ha llegado se queda en el stock. Si sigues necesitando esas unidades, hazle otro pedido.</p>
        </div>

        <div class="panel-pie">
            <span><x-icono nombre="alerta" :tam="16" /> Después no se podrán registrar más recepciones de este pedido.</span>
            <div class="botones">
                <a href="{{ route('compras.show', $pedido) }}" class="boton boton-claro">No, volver</a>
                <button type="submit" class="boton"><x-icono nombre="archivar" :tam="16" /> Sí, cerrar con faltas</button>
            </div>
        </div>
    </form>
@else
    {{-- Cancelar va en rojo (panel-peligro); cerrar con faltas es algo normal y va en el panel de siempre --}}
    <form method="POST" action="{{ route('compras.cancelar', $pedido) }}" class="panel panel-estrecho panel-peligro">
        @csrf
        <div class="panel-cabecera">
            <h2><x-icono nombre="prohibido" :tam="19" /> ¿Cancelar el pedido?</h2>
        </div>

        <div class="panel-cuerpo texto-confirmar">
            <p>Vas a cancelar el pedido <strong class="codigo">{{ $pedido->numero }}</strong>
               a <strong>{{ $pedido->proveedor->nombre }}</strong> ({{ euros($pedido->total) }}).</p>
            <p>Todavía no ha llegado nada, así que el stock no cambia. El pedido no se borra: se queda en la lista como "Cancelado".</p>
            <p>Acuérdate de avisar al proveedor de que ya no lo quieres.</p>
        </div>

        <div class="panel-pie">
            <span><x-icono nombre="alerta" :tam="16" /> Esta acción no se puede deshacer.</span>
            <div class="botones">
                <a href="{{ route('compras.show', $pedido) }}" class="boton boton-claro">No, volver</a>
                <button type="submit" class="boton boton-peligro"><x-icono nombre="prohibido" :tam="16" /> Sí, cancelar</button>
            </div>
        </div>
    </form>
@endif
@endsection

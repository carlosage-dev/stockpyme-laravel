@extends('layouts.app')

@section('titulo', 'Recepción del pedido ' . $pedido->numero)

@section('contenido')
<div class="titulo-pagina">
    <div>
        <p class="miga">Compras &nbsp;/&nbsp; <a href="{{ route('compras.index') }}">Pedidos a proveedor</a> &nbsp;/&nbsp;
           <a href="{{ route('compras.show', $pedido) }}">{{ $pedido->numero }}</a> &nbsp;/&nbsp; Recepción</p>
        <h1>Registrar recepción <span class="codigo">{{ $pedido->numero }}</span></h1>
        <p class="subtitulo">{{ $pedido->proveedor->nombre }} · Escribe en "Llega ahora" lo que ha llegado de verdad. Por defecto está puesto todo lo que falta.</p>
    </div>
    <div class="botones-titulo">
        <a href="{{ route('compras.show', $pedido) }}" class="boton boton-claro"><x-icono nombre="volver" :tam="16" /> Volver al pedido</a>
    </div>
</div>

@if ($errors->any())
    <div class="error ancho-editor">
        <x-icono nombre="alerta" />
        <ul>
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

{{-- Cambia datos (stock y movimientos): POST --}}
<form method="POST" action="{{ route('compras.recibir', $pedido) }}" class="panel ancho-editor">
    @csrf

    <div class="panel-cabecera">
        <h2><x-icono nombre="recibir" :tam="19" /> ¿Qué ha llegado?</h2>
        <span class="contador-panel">{{ count($pendientes) }}</span>
        <div class="panel-cabecera-extra">
            {{-- Si solo ha llegado una parte pequeña, es más cómodo empezar con todo a 0 --}}
            <a href="{{ route('compras.recibir', [$pedido, 'vacio' => 1]) }}" class="boton boton-claro boton-pequeno">Empezar con todo a 0</a>
        </div>
    </div>

    <div class="tabla-scroll">
        <table class="tabla-fija tabla-lineas tabla-recepcion">
            <tr>
                <th>Código</th>
                <th>Descripción</th>
                <th class="numero">Pedido</th>
                <th class="numero">Ya recibido</th>
                <th class="numero">Falta</th>
                <th class="numero">Llega ahora</th>
            </tr>
            @foreach ($pendientes as $linea)
                <tr>
                    <td><span class="codigo">{{ $linea->codigo }}</span></td>
                    <td class="texto-fuerte">{{ $linea->descripcion }}</td>
                    <td class="numero">{{ $linea->cantidad }}</td>
                    <td class="numero {{ $linea->cantidad_recibida == 0 ? 'texto-gris' : '' }}">{{ $linea->cantidad_recibida }}</td>
                    <td class="numero"><b>{{ $linea->falta }}</b></td>
                    {{-- name="llega[7]": llega como un array con el id de cada línea como clave.
                         old('llega.7', ...): si hubo un error, lo que se había escrito --}}
                    <td class="numero">
                        <input type="text" inputmode="numeric" name="llega[{{ $linea->id_linea }}]" class="campo-numero"
                               value="{{ old('llega.' . $linea->id_linea, $llegan[$linea->id_linea]) }}"
                               aria-label="Unidades de {{ $linea->codigo }} que llegan ahora">
                    </td>
                </tr>
            @endforeach
        </table>
    </div>

    <div class="panel-cuerpo">
        <div class="campo campo-albaran">
            <label for="albaran">Nº de albarán del proveedor <span class="texto-gris">(opcional)</span></label>
            <input type="text" name="albaran" id="albaran" maxlength="100" placeholder="Ej: ALB-2026-0457" value="{{ old('albaran') }}">
            <small class="texto-gris">Se guarda en las observaciones de cada entrada, para saber con qué papel llegó la mercancía.</small>
        </div>
    </div>

    <div class="panel-pie">
        <span><x-icono nombre="info" :tam="16" /> Cada línea con más de 0 crea una entrada en Movimientos y sube el stock. Si llega menos de lo que falta, el pedido queda "Recibido en parte".</span>
        <div class="botones">
            <a href="{{ route('compras.show', $pedido) }}" class="boton boton-claro">Cancelar</a>
            <button type="submit" class="boton boton-exito"><x-icono nombre="recibir" :tam="17" /> Registrar entrada en el stock</button>
        </div>
    </div>
</form>
@endsection

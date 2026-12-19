@extends('layouts.app')

@section('titulo', 'Servir pedido ' . $pedido->numero)

@section('contenido')
<div class="titulo-pagina">
    <div>
        <p class="miga">Ventas &nbsp;/&nbsp; <a href="{{ route('pedidos.index') }}">Pedidos</a> &nbsp;/&nbsp;
           <a href="{{ route('pedidos.show', $pedido) }}">{{ $pedido->numero }}</a> &nbsp;/&nbsp; Servir</p>
        <h1>Servir pedido <span class="codigo">{{ $pedido->numero }}</span></h1>
        <p class="subtitulo">{{ $pedido->cliente_nombre }} · Escribe en "Sale ahora" lo que entregas. Por defecto está puesto lo que falta (o el stock que hay, si es menos).</p>
    </div>
    <div class="botones-titulo">
        <a href="{{ route('pedidos.show', $pedido) }}" class="boton boton-claro"><x-icono nombre="volver" :tam="16" /> Volver al pedido</a>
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

@if ($hayFaltaDeStock)
    <div class="banner-aviso ancho-editor" role="status">
        <span class="banner-icono"><x-icono nombre="alerta" /></span>
        <div>
            <div class="banner-titulo">No hay stock para servirlo todo</div>
            <div class="banner-texto">Sirve ahora lo que hay: el pedido quedará "Servido en parte" y podrás servir el resto cuando llegue la mercancía.</div>
        </div>
    </div>
@endif

{{-- Cambia datos (stock y movimientos): POST --}}
<form method="POST" action="{{ route('pedidos.servir', $pedido) }}" class="panel ancho-editor">
    @csrf

    <div class="panel-cabecera">
        <h2><x-icono nombre="enviar" :tam="19" /> ¿Qué sale ahora?</h2>
        <span class="contador-panel">{{ $pendientes->count() }}</span>
        @if ($pendientes->isNotEmpty())
            <div class="panel-cabecera-extra">
                {{-- Si solo se entrega una parte pequeña, es más cómodo empezar con todo a 0 --}}
                <a href="{{ route('pedidos.servir', [$pedido, 'vacio' => 1]) }}" class="boton boton-claro boton-pequeno">Empezar con todo a 0</a>
            </div>
        @endif
    </div>

    @if ($pendientes->isNotEmpty())
        <div class="tabla-scroll">
            <table class="tabla-fija tabla-lineas tabla-servir">
                <tr>
                    <th>Código</th>
                    <th>Descripción</th>
                    <th class="numero">Pedido</th>
                    <th class="numero">Ya servido</th>
                    <th class="numero">Falta</th>
                    <th class="numero">En stock</th>
                    <th class="numero">Sale ahora</th>
                </tr>
                @foreach ($pendientes as $linea)
                    <tr>
                        <td><span class="codigo">{{ $linea->codigo }}</span></td>
                        <td class="texto-fuerte">{{ $linea->descripcion }}</td>
                        <td class="numero">{{ (int) $linea->cantidad }}</td>
                        <td class="numero {{ $linea->cantidad_servida == 0 ? 'texto-gris' : '' }}">{{ (int) $linea->cantidad_servida }}</td>
                        <td class="numero"><b>{{ $linea->falta }}</b></td>
                        {{-- En rojo si no llega para todo lo que falta --}}
                        <td class="numero {{ $linea->stock < $linea->falta ? 'texto-rojo' : 'texto-verde' }}"><b>{{ $linea->stock }}</b></td>
                        {{-- sale[id_linea]: llega al controlador como un array con el id de cada línea como clave.
                             old() recupera lo escrito si vuelve con errores --}}
                        <td class="numero">
                            <input type="text" inputmode="numeric" name="sale[{{ $linea->id_linea }}]" class="campo-numero"
                                   value="{{ old('sale.' . $linea->id_linea, $salen[$linea->id_linea]) }}"
                                   aria-label="Unidades de {{ $linea->codigo }} que salen ahora">
                        </td>
                    </tr>
                @endforeach
            </table>
        </div>
    @else
        {{-- Pedido sin productos del almacén (solo líneas libres): no hay nada que sacar del stock --}}
        <div class="panel-cuerpo texto-confirmar">
            <p>Este pedido no lleva productos del almacén, solo líneas libres (servicios, mano de obra, portes...).</p>
            <p>Cuando lo hayas entregado, pulsa "Marcar como servido". El stock no cambia.</p>
        </div>
    @endif

    <div class="panel-cuerpo">
        @if ($pendientes->isNotEmpty() && $lineasLibres > 0)
            <p class="nota-libres">
                <x-icono nombre="info" :tam="16" />
                {{ $lineasLibres == 1 ? 'La línea libre del pedido no sale del almacén, por eso no aparece aquí.'
                                      : "Las $lineasLibres líneas libres del pedido no salen del almacén, por eso no aparecen aquí." }}
            </p>
        @endif
        <div class="campo campo-albaran">
            <label for="albaran">Nº de albarán de entrega <span class="texto-gris">(opcional)</span></label>
            <input type="text" name="albaran" id="albaran" maxlength="100" placeholder="Ej: ALB-2026-0031" value="{{ old('albaran') }}">
            <small class="texto-gris">Se guarda en las observaciones de cada salida, para saber con qué papel se entregó.</small>
        </div>
    </div>

    <div class="panel-pie">
        <span><x-icono nombre="info" :tam="16" /> Cada línea con más de 0 crea una salida en Movimientos y baja el stock. Nunca sale más de lo que hay.</span>
        <div class="botones">
            <a href="{{ route('pedidos.show', $pedido) }}" class="boton boton-claro">Cancelar</a>
            <button type="submit" class="boton boton-exito">
                <x-icono nombre="enviar" :tam="17" /> {{ $pendientes->isNotEmpty() ? 'Registrar salida del stock' : 'Marcar como servido' }}
            </button>
        </div>
    </div>
</form>
@endsection

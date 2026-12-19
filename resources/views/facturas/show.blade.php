@extends('layouts.app')

@section('titulo', 'Factura ' . $factura->numero)

@section('contenido')
<div class="titulo-pagina">
    <div>
        <p class="miga">Ventas &nbsp;/&nbsp; <a href="{{ route('facturas.index') }}">Facturas</a> &nbsp;/&nbsp; {{ $factura->numero }}</p>
        <h1>
            Factura <span class="codigo">{{ $factura->numero }}</span>
            <span class="estado estado-{{ $factura->estadoVisible() }}">{{ $factura->textoEstado() }}</span>
        </h1>
        <p class="subtitulo">{{ $factura->cliente_nombre }} · {{ $factura->fecha->format('d/m/Y') }} · {{ euros($factura->total) }}</p>
    </div>
    <div class="botones-titulo">
        {{-- PDF: target="_blank" lo abre en una pestaña nueva --}}
        <a href="{{ route('facturas.pdf', $factura) }}" target="_blank" class="boton boton-claro"><x-icono nombre="documento" :tam="16" /> Ver PDF</a>
        <a href="{{ route('facturas.pdf', [$factura, 'descargar' => 1]) }}" class="boton"><x-icono nombre="descargar" :tam="16" /> Descargar</a>
    </div>
</div>

@include('partes.mensajes')

{{-- COBRO: en qué punto está y botón para marcarla como cobrada (o deshacerlo) --}}
<div class="barra-estado {{ $factura->estaVencida() ? 'barra-estado-peligro' : '' }}">
    @if ($factura->estaCobrada())
        <x-icono nombre="check" :tam="17" /> Cobrada el {{ $factura->fecha_cobro->format('d/m/Y') }}.
        <form method="POST" action="{{ route('facturas.cobro', $factura) }}" class="a-la-derecha">
            @csrf
            <input type="hidden" name="accion" value="pendiente">
            <button type="submit" class="boton boton-claro boton-pequeno"><x-icono nombre="recalcular" :tam="15" /> Deshacer cobro</button>
        </form>
    @else
        @if ($factura->estaVencida())
            <x-icono nombre="alerta" :tam="17" /> Vencida: tenía que estar pagada el {{ $factura->vencimiento->format('d/m/Y') }}
            (hace {{ $factura->diasVencida() == 1 ? '1 día' : $factura->diasVencida() . ' días' }}).
        @else
            <x-icono nombre="calendario" :tam="17" /> Pendiente de cobro: vence el {{ $factura->vencimiento->format('d/m/Y') }}.
        @endif
        {{-- Marcar como cobrada: por defecto con fecha de hoy (se puede poner el día en que llegó el pago) --}}
        <form method="POST" action="{{ route('facturas.cobro', $factura) }}" class="a-la-derecha">
            @csrf
            <input type="hidden" name="accion" value="cobrar">
            <label for="fecha_cobro">Cobrada el</label>
            <input type="date" name="fecha_cobro" id="fecha_cobro" class="campo-fecha-cobro"
                   min="{{ $factura->fecha->toDateString() }}" max="{{ today()->toDateString() }}"
                   value="{{ old('fecha_cobro', today()->toDateString()) }}">
            <button type="submit" class="boton boton-exito boton-pequeno"><x-icono nombre="cobrar" :tam="15" /> Marcar como cobrada</button>
        </form>
    @endif
</div>

{{-- ORIGEN: de qué pedido sale --}}
<div class="barra-estado">
    <x-icono nombre="carrito" :tam="17" /> Sale del pedido
    <a href="{{ route('pedidos.show', $factura->id_pedido_cliente) }}" class="codigo">{{ $factura->pedido->numero }}</a>
    <small>(una factura emitida no se cambia ni se borra: si hay un error, se corrige con una factura rectificativa)</small>
</div>

{{-- CABECERA: cliente y datos de la factura --}}
<section class="panel">
    <div class="panel-cabecera">
        <h2><x-icono nombre="factura" :tam="19" /> Datos de la factura</h2>
    </div>
    <div class="panel-cuerpo cabecera-documento">
        @include('documentos.cliente', ['doc' => $factura])
        <div>
            <h4 class="titulo-bloque">Documento</h4>
            <dl class="datos-ficha">
                <dt>Fecha</dt>
                <dd>{{ $factura->fecha->format('d/m/Y') }}</dd>
                <dt>Vencimiento</dt>
                <dd>{{ $factura->vencimiento->format('d/m/Y') }}</dd>
                <dt>Forma de pago</dt>
                <dd>{{ $factura->textoFormaPago() }}</dd>
                <dt>Creada</dt>
                <dd>{{ $factura->fecha_creacion->format('d/m/Y H:i') }}</dd>
            </dl>
        </div>
    </div>
</section>

{{-- LÍNEAS (solo lectura) Y TOTALES --}}
<section class="panel">
    <div class="panel-cabecera">
        <h2><x-icono nombre="paquete" :tam="19" /> Líneas</h2>
        <span class="contador-panel">{{ $factura->lineas->count() }}</span>
    </div>
    @include('documentos.lineas', ['lineas' => $factura->lineas])
    <div class="panel-cuerpo zona-totales">
        @include('documentos.totales')
    </div>
    @if ($factura->condiciones)
        <div class="condiciones">
            <h4 class="titulo-bloque">Condiciones</h4>
            <p>{!! nl2br(e($factura->condiciones)) !!}</p>
        </div>
    @endif
</section>
@endsection

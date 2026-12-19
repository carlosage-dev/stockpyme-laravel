@extends('layouts.app')

@section('titulo', 'Presupuesto ' . $presupuesto->numero)

@section('contenido')
<div class="titulo-pagina">
    <div>
        <p class="miga">Ventas &nbsp;/&nbsp; <a href="{{ route('presupuestos.index') }}">Presupuestos</a> &nbsp;/&nbsp; {{ $presupuesto->numero }}</p>
        <h1>
            Presupuesto <span class="codigo">{{ $presupuesto->numero }}</span>
            <span class="estado estado-{{ $presupuesto->estado }}">{{ $presupuesto->textoEstado() }}</span>
            @if ($presupuesto->haCaducado())
                <span class="aviso">Caducado</span>
            @endif
        </h1>
        <p class="subtitulo">{{ $presupuesto->cliente_nombre }} · {{ $presupuesto->fecha->format('d/m/Y') }} · {{ euros($presupuesto->total) }}</p>
    </div>
    <div class="botones-titulo">
        {{-- PDF: target="_blank" lo abre en una pestaña nueva --}}
        <a href="{{ route('presupuestos.pdf', $presupuesto) }}" target="_blank" class="boton boton-claro"><x-icono nombre="documento" :tam="16" /> Ver PDF</a>
        <a href="{{ route('presupuestos.pdf', [$presupuesto, 'descargar' => 1]) }}" class="boton boton-claro"><x-icono nombre="descargar" :tam="16" /> Descargar</a>
        @if ($presupuesto->sePuedeEditar())
            <a href="{{ route('presupuestos.edit', [$presupuesto, 'cargar' => 1]) }}" class="boton boton-claro"><x-icono nombre="editar" :tam="16" /> Editar</a>
        @endif
        @if (!$presupuesto->tienePedido())
            <a href="{{ route('presupuestos.borrar', $presupuesto) }}" class="boton boton-borrar"><x-icono nombre="borrar" :tam="16" /> Borrar</a>
        @endif
        {{-- ENVIAR A PEDIDO: activo solo si está aceptado y todavía no tiene pedido.
             Es un formulario POST porque crea datos (un pedido nuevo) --}}
        @if ($presupuesto->sePuedeEnviarAPedido())
            <form method="POST" action="{{ route('presupuestos.pedido', $presupuesto) }}" class="form-en-linea">
                @csrf
                <button type="submit" class="boton boton-exito"><x-icono nombre="carrito" :tam="16" /> Enviar a pedido</button>
            </form>
        @else
            <button type="button" class="boton" disabled
                    title="{{ $presupuesto->tienePedido() ? 'Ya se ha enviado a pedido' : 'Solo se pueden enviar a pedido los presupuestos aceptados' }}"><x-icono nombre="carrito" :tam="16" /> Enviar a pedido</button>
        @endif
    </div>
</div>

@include('partes.mensajes')

@if ($hayCambiosSinGuardar)
    <div class="aviso-borrador">
        <x-icono nombre="editar" /> Tienes cambios sin guardar en este presupuesto.
        <a href="{{ route('presupuestos.edit', $presupuesto) }}" class="boton boton-claro">Seguir editando</a>
    </div>
@endif

{{-- ESTADO: un formulario con un botón por cada estado al que se puede pasar --}}
<div class="barra-estado">
    @if ($presupuesto->tienePedido())
        <span class="estado estado-aceptado">Aceptado</span> Enviado a pedido:
        <a href="{{ route('pedidos.show', $presupuesto->pedido) }}" class="codigo">{{ $presupuesto->pedido->numero }}</a>
        <small>(para cambiar su estado o volver a enviarlo, primero hay que borrar ese pedido)</small>
    @else
        <form method="POST" action="{{ route('presupuestos.estado', $presupuesto) }}">
            @csrf
            <span class="etiqueta-campo">Cambiar estado a:</span>
            @foreach (\App\Models\Presupuesto::ESTADOS as $valor => $texto)
                @if ($valor != $presupuesto->estado)
                    <button type="submit" name="estado" value="{{ $valor }}" class="boton-estado estado-{{ $valor }}">{{ $texto }}</button>
                @endif
            @endforeach
        </form>
        @if ($presupuesto->estado != 'aceptado')
            <small>Para poder enviarlo a pedido, márcalo antes como Aceptado.</small>
        @endif
    @endif
</div>

{{-- CABECERA: cliente y datos del documento --}}
<section class="panel">
    <div class="panel-cabecera">
        <h2><x-icono nombre="documento" :tam="19" /> Datos del presupuesto</h2>
    </div>
    <div class="panel-cuerpo cabecera-documento">
        @include('documentos.cliente', ['doc' => $presupuesto])
        <div>
            <h4 class="titulo-bloque">Documento</h4>
            <dl class="datos-ficha">
                <dt>Fecha</dt>
                <dd>{{ $presupuesto->fecha->format('d/m/Y') }}</dd>
                <dt>Válido hasta</dt>
                <dd>{{ $presupuesto->fechaValidez()->format('d/m/Y') }} <small>({{ $presupuesto->validez_dias }} días)</small></dd>
                <dt>Creado</dt>
                <dd>{{ $presupuesto->fecha_creacion->format('d/m/Y H:i') }}</dd>
            </dl>
        </div>
    </div>
</section>

{{-- LÍNEAS (solo lectura) Y TOTALES --}}
<section class="panel">
    <div class="panel-cabecera">
        <h2><x-icono nombre="paquete" :tam="19" /> Líneas</h2>
        <span class="contador-panel">{{ $presupuesto->lineas->count() }}</span>
    </div>
    @include('documentos.lineas', ['lineas' => $presupuesto->lineas])
    <div class="panel-cuerpo zona-totales">
        @include('documentos.totales')
    </div>
    @if ($presupuesto->condiciones)
        <div class="condiciones">
            <h4 class="titulo-bloque">Condiciones</h4>
            {{-- nl2br(e(...)): primero se escapa el texto y luego los saltos de línea pasan a <br> --}}
            <p>{!! nl2br(e($presupuesto->condiciones)) !!}</p>
        </div>
    @endif
</section>
@endsection

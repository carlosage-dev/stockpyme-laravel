@extends('layouts.app')

@section('titulo', 'Facturar el pedido ' . $pedido->numero)

@section('contenido')
<div class="titulo-pagina">
    <div>
        <p class="miga">Ventas &nbsp;/&nbsp; <a href="{{ route('pedidos.index') }}">Pedidos</a> &nbsp;/&nbsp;
           <a href="{{ route('pedidos.show', $pedido) }}">{{ $pedido->numero }}</a> &nbsp;/&nbsp; Facturar</p>
        <h1>Facturar el pedido <span class="codigo">{{ $pedido->numero }}</span></h1>
        <p class="subtitulo">La factura copia el cliente, las líneas y los totales del pedido. Solo falta decir cuándo y cómo te van a pagar.</p>
    </div>
    <div class="botones-titulo">
        <a href="{{ route('pedidos.show', $pedido) }}" class="boton boton-claro"><x-icono nombre="volver" :tam="16" /> Volver al pedido</a>
    </div>
</div>

@include('partes.mensajes', ['estrecho' => true])

{{-- Crea la factura: POST --}}
<form method="POST" action="{{ route('facturas.store', $pedido) }}" class="panel panel-estrecho">
    @csrf

    <div class="panel-cabecera">
        <h2><x-icono nombre="factura" :tam="19" /> Nueva factura</h2>
        <div class="panel-cabecera-extra">
            <span class="nota-obligatorios">Fecha de la factura: <b>hoy, {{ today()->format('d/m/Y') }}</b></span>
        </div>
    </div>

    {{-- RESUMEN de lo que se va a facturar --}}
    <div class="panel-cuerpo resumen-factura">
        <div>
            <span class="etiqueta-campo">Cliente</span>
            <strong>{{ $pedido->cliente_nombre }}</strong>
        </div>
        <div>
            <span class="etiqueta-campo">Líneas</span>
            <strong>{{ $pedido->lineas->count() }}</strong>
        </div>
        <div>
            <span class="etiqueta-campo">Base imponible</span>
            <strong>{{ euros($totales['base']) }}</strong>
        </div>
        <div>
            <span class="etiqueta-campo">Total con IVA</span>
            <strong class="importe-grande">{{ euros($totales['total']) }}</strong>
        </div>
    </div>

    <div class="panel-cuerpo rejilla-campos">
        {{-- NIF y dirección: si el pedido ya los tiene se enseñan; si no, hay que escribirlos --}}
        <div class="campo">
            @if ($pedido->cliente_nif)
                <span class="etiqueta-campo">NIF / CIF del cliente</span>
                <p class="dato-fijo"><span class="codigo">{{ $pedido->cliente_nif }}</span></p>
            @else
                <label for="cliente_nif">NIF / CIF del cliente <span class="obligatorio">*</span></label>
                <input type="text" name="cliente_nif" id="cliente_nif" maxlength="15" value="{{ old('cliente_nif') }}">
                <small>El pedido no lo tiene y en una factura es obligatorio. Se guarda solo en la factura.</small>
            @endif
        </div>

        <div class="campo">
            @if ($pedido->cliente_direccion)
                <span class="etiqueta-campo">Dirección del cliente</span>
                <p class="dato-fijo">{{ $pedido->cliente_direccion }}</p>
            @else
                <label for="cliente_direccion">Dirección del cliente <span class="obligatorio">*</span></label>
                <input type="text" name="cliente_direccion" id="cliente_direccion" maxlength="255" value="{{ old('cliente_direccion') }}">
                <small>También es obligatoria en una factura. Se guarda solo en la factura.</small>
            @endif
        </div>

        <div class="campo">
            <label for="vencimiento">Vencimiento <span class="obligatorio">*</span></label>
            <input type="date" name="vencimiento" id="vencimiento" min="{{ today()->toDateString() }}"
                   value="{{ old('vencimiento', today()->addDays(30)->toDateString()) }}">
            <small>Hasta cuándo tiene el cliente para pagar. Por defecto, 30 días.</small>
        </div>

        <div class="campo">
            <label for="forma_pago">Forma de pago <span class="obligatorio">*</span></label>
            <select name="forma_pago" id="forma_pago">
                @foreach (App\Models\Factura::FORMAS_PAGO as $valor => $texto)
                    <option value="{{ $valor }}" @selected(old('forma_pago', 'transferencia') == $valor)>{{ $texto }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="panel-pie">
        <span><x-icono nombre="alerta" :tam="16" /> Una factura creada ya no se puede cambiar ni borrar.</span>
        <div class="botones">
            <a href="{{ route('pedidos.show', $pedido) }}" class="boton boton-claro">Cancelar</a>
            <button type="submit" class="boton boton-exito"><x-icono nombre="factura" :tam="17" /> Crear factura</button>
        </div>
    </div>
</form>
@endsection

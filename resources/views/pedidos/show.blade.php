@extends('layouts.app')

@section('titulo', 'Pedido ' . $pedido->numero)

@section('contenido')
<div class="titulo-pagina">
    <div>
        <p class="miga">Ventas &nbsp;/&nbsp; <a href="{{ route('pedidos.index') }}">Pedidos</a> &nbsp;/&nbsp; {{ $pedido->numero }}</p>
        <h1>
            Pedido <span class="codigo">{{ $pedido->numero }}</span>
            <span class="estado estado-{{ $pedido->estado }}">{{ $pedido->textoEstado() }}</span>
        </h1>
        <p class="subtitulo">{{ $pedido->cliente_nombre }} · {{ $pedido->fecha->format('d/m/Y') }} · {{ euros($pedido->total) }}</p>
    </div>
    <div class="botones-titulo">
        {{-- PDF: target="_blank" lo abre en una pestaña nueva --}}
        <a href="{{ route('pedidos.pdf', $pedido) }}" target="_blank" class="boton boton-claro"><x-icono nombre="documento" :tam="16" /> Ver PDF</a>
        <a href="{{ route('pedidos.pdf', [$pedido, 'descargar' => 1]) }}" class="boton boton-claro"><x-icono nombre="descargar" :tam="16" /> Descargar</a>
        @if ($pedido->estaPendiente())
            <a href="{{ route('pedidos.borrar', $pedido) }}" class="boton boton-borrar"><x-icono nombre="borrar" :tam="16" /> Borrar</a>
            <a href="{{ route('pedidos.cancelar', $pedido) }}" class="boton boton-borrar"><x-icono nombre="prohibido" :tam="16" /> Cancelar</a>
            <a href="{{ route('pedidos.edit', [$pedido, 'cargar' => 1]) }}" class="boton boton-claro"><x-icono nombre="editar" :tam="16" /> Editar</a>
        @endif
        @if ($pedido->puedeServirse())
            <a href="{{ route('pedidos.servir', $pedido) }}" class="boton boton-exito"><x-icono nombre="enviar" :tam="16" /> Servir</a>
        @endif
        {{-- Factura: se crea cuando el pedido está servido entero (1 pedido = 1 factura) --}}
        @if ($pedido->puedeFacturarse())
            <a href="{{ route('facturas.create', $pedido) }}" class="boton boton-exito"><x-icono nombre="factura" :tam="16" /> Crear factura</a>
        @elseif ($pedido->factura)
            <a href="{{ route('facturas.show', $pedido->factura) }}" class="boton"><x-icono nombre="factura" :tam="16" /> Ver factura</a>
        @endif
    </div>
</div>

@include('partes.mensajes')

@if ($hayCambiosSinGuardar)
    <div class="aviso-borrador">
        <x-icono nombre="editar" /> Tienes cambios sin guardar en este pedido.
        <a href="{{ route('pedidos.edit', $pedido) }}" class="boton boton-claro">Seguir editando</a>
    </div>
@endif

{{-- EN QUÉ PUNTO ESTÁ EL PEDIDO --}}
<div class="barra-estado">
    @switch($pedido->estado)
        @case('pendiente')
            <x-icono nombre="carrito" :tam="17" /> Pendiente: todavía no ha salido nada del almacén.
            <small>Cuando prepares la mercancía, pulsa "Servir" y saldrá del stock. Si el cliente ya no lo quiere, cancélalo.</small>
            @break
        @case('parcial')
            <x-icono nombre="carrito" :tam="17" /> Servido en parte: faltan {{ $pedido->unidadesPendientes() }} unidades por entregar.
            <small>Pulsa "Servir" cuando tengas el resto en el almacén.</small>
            @break
        @case('servido')
            <x-icono nombre="check" :tam="17" /> Servido: todo lo pedido está entregado.
            @if ($pedido->factura)
                Facturado en la factura <a href="{{ route('facturas.show', $pedido->factura) }}" class="codigo">{{ $pedido->factura->numero }}</a>
            @else
                <small>Ya puedes hacer la factura con "Crear factura".</small>
            @endif
            @break
        @default
            <x-icono nombre="prohibido" :tam="17" /> Cancelado: no salió nada del almacén y el stock no cambió.
    @endswitch
</div>

{{-- ORIGEN: de qué presupuesto viene, o si es un pedido directo --}}
<div class="barra-estado">
    @if ($pedido->vieneDePresupuesto())
        <x-icono nombre="documento" :tam="17" /> Viene del presupuesto
        <a href="{{ route('presupuestos.show', $pedido->id_presupuesto) }}" class="codigo">{{ $pedido->presupuesto->numero }}</a>
        @if ($pedido->estaPendiente())
            <small>(si borras este pedido, el presupuesto vuelve a poder enviarse a pedido)</small>
        @endif
    @else
        <x-icono nombre="carrito" :tam="17" /> Pedido directo <small>(hecho sin presupuesto previo)</small>
    @endif
</div>

{{-- CABECERA: cliente y datos del documento --}}
<section class="panel">
    <div class="panel-cabecera">
        <h2><x-icono nombre="carrito" :tam="19" /> Datos del pedido</h2>
    </div>
    <div class="panel-cuerpo cabecera-documento">
        @include('documentos.cliente', ['doc' => $pedido])
        <div>
            <h4 class="titulo-bloque">Documento</h4>
            <dl class="datos-ficha">
                <dt>Fecha</dt>
                <dd>{{ $pedido->fecha->format('d/m/Y') }}</dd>
                <dt>Creado</dt>
                <dd>{{ $pedido->fecha_creacion->format('d/m/Y H:i') }}</dd>
            </dl>
        </div>
    </div>
</section>

{{-- LÍNEAS (solo lectura) Y TOTALES --}}
<section class="panel">
    <div class="panel-cabecera">
        <h2><x-icono nombre="paquete" :tam="19" /> Líneas</h2>
        <span class="contador-panel">{{ $pedido->lineas->count() }}</span>
    </div>
    @include('documentos.lineas', ['lineas' => $pedido->lineas, 'conServido' => true])
    <div class="panel-cuerpo zona-totales">
        @include('documentos.totales')
    </div>
    @if ($pedido->condiciones)
        <div class="condiciones">
            <h4 class="titulo-bloque">Condiciones</h4>
            <p>{!! nl2br(e($pedido->condiciones)) !!}</p>
        </div>
    @endif
</section>

{{-- ENTREGAS: cada salida de stock hecha con este pedido (movimientos con id_pedido_cliente) --}}
@if ($salidas->isNotEmpty())
    <section class="panel">
        <div class="panel-cabecera">
            <h2><x-icono nombre="enviar" :tam="19" /> Entregas</h2>
            <span class="contador-panel">{{ $salidas->count() }}</span>
        </div>
        <div class="tabla-scroll">
            <table class="tabla-fija tabla-salidas">
                <tr>
                    <th>Fecha</th>
                    <th>Producto</th>
                    <th class="numero">Unidades</th>
                    <th>Usuario</th>
                    <th>Observaciones</th>
                </tr>
                @foreach ($salidas as $mov)
                    <tr>
                        <td class="texto-gris">{{ $mov->fecha->format('d/m/Y H:i') }}</td>
                        <td>
                            <span class="codigo">{{ $mov->producto->codigo }}</span>
                            <span class="texto-fuerte">{{ $mov->producto->nombre }}</span>
                        </td>
                        <td class="numero texto-rojo"><b>−{{ $mov->cantidad }}</b></td>
                        <td>{{ $mov->usuario?->nombre }}</td>
                        <td class="texto-gris">{{ $mov->observaciones }}</td>
                    </tr>
                @endforeach
            </table>
        </div>
    </section>
@endif
@endsection

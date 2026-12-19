@extends('layouts.app')

@section('titulo', 'Presupuestos')

@section('contenido')
<div class="titulo-pagina">
    <div>
        <p class="miga">Ventas &nbsp;/&nbsp; Presupuestos</p>
        <h1>Presupuestos</h1>
        <p class="subtitulo">Crea, envía y convierte presupuestos en pedidos.</p>
    </div>
    <div class="botones-titulo">
        <a href="{{ route('presupuestos.create') }}" class="boton"><x-icono nombre="mas" /> Nuevo presupuesto</a>
    </div>
</div>

@include('partes.mensajes')

@if ($hayBorrador)
    <div class="aviso-borrador">
        <x-icono nombre="editar" /> Tienes un presupuesto nuevo a medias sin guardar.
        <a href="{{ route('presupuestos.create') }}" class="boton boton-claro">Continuar con él</a>
    </div>
@endif

{{-- RESUMEN --}}
<div class="tarjetas">
    <div class="tarjeta">
        <div class="tarjeta-cabecera"><span class="tarjeta-icono tarjeta-icono-ambar"><x-icono nombre="enviar" :tam="17" /></span> Pendientes de respuesta</div>
        <div class="tarjeta-cuerpo">
            <span class="tarjeta-numero">{{ $totalesEstado['enviado'] }}</span>
            <span class="tarjeta-texto">enviados al cliente</span>
        </div>
    </div>
    <div class="tarjeta tarjeta-entrada">
        <div class="tarjeta-cabecera"><span class="tarjeta-icono"><x-icono nombre="check" :tam="17" /></span> Aceptados</div>
        <div class="tarjeta-cuerpo">
            <span class="tarjeta-numero">{{ $totalesEstado['aceptado'] }}</span>
            <span class="tarjeta-texto">se pueden pasar a pedido</span>
        </div>
    </div>
    <div class="tarjeta">
        <div class="tarjeta-cabecera"><span class="tarjeta-icono"><x-icono nombre="euro" :tam="17" /></span> Importe presupuestado</div>
        <div class="tarjeta-cuerpo">
            <span class="tarjeta-numero">{{ euros($presupuestos->sum('total')) }}</span>
            <span class="tarjeta-texto">suma de los {{ $presupuestos->count() }} presupuestos de la lista</span>
        </div>
    </div>
</div>

<section class="panel">
    <div class="panel-cabecera">
        <h2><x-icono nombre="documento" :tam="19" /> Listado de presupuestos</h2>
        <span class="contador-panel">{{ $presupuestos->count() }}</span>

        {{-- BUSCADOR (GET: solo consulta). Se busca al pulsar Enter --}}
        <div class="panel-cabecera-extra">
            <form method="GET" action="{{ route('presupuestos.index') }}" class="buscador">
                @if ($estado != '')
                    <input type="hidden" name="estado" value="{{ $estado }}">
                @endif
                <div class="campo-busqueda">
                    <x-icono nombre="buscar" />
                    <input type="search" name="buscar" placeholder="Buscar por número, cliente o NIF"
                           value="{{ $buscar }}" aria-label="Buscar presupuestos">
                </div>
            </form>
        </div>
    </div>

    {{-- PESTAÑAS POR ESTADO --}}
    <div class="panel-barra">
        <nav class="pestanas" aria-label="Filtrar por estado">
            <a href="{{ request()->fullUrlWithQuery(['estado' => null]) }}" class="{{ $estado == '' ? 'activa' : '' }}">
                Todos <span class="contador">{{ array_sum($totalesEstado) }}</span>
            </a>
            @foreach (['borrador' => 'Borrador', 'enviado' => 'Enviados', 'aceptado' => 'Aceptados', 'rechazado' => 'Rechazados'] as $valor => $texto)
                <a href="{{ request()->fullUrlWithQuery(['estado' => $valor]) }}" class="{{ $estado == $valor ? 'activa' : '' }}">
                    {{ $texto }} <span class="contador">{{ $totalesEstado[$valor] }}</span>
                </a>
            @endforeach
        </nav>
        @if ($buscar != '')
            <a href="{{ request()->fullUrlWithQuery(['buscar' => null]) }}" class="enlace-limpiar">Quitar búsqueda</a>
        @endif
    </div>

    @if ($presupuestos->isEmpty())
        <div class="vacio">
            <p>No hay presupuestos que coincidan.</p>
            <a href="{{ route('presupuestos.index') }}">Ver todos</a>
        </div>
    @else
        {{-- En pantallas estrechas la tabla se desliza de lado (en vez de aplastar las columnas) --}}
        <div class="tabla-scroll">
            <table class="tabla-fija tabla-presupuestos">
                <tr>
                    <th>Número</th>
                    <th>Fecha</th>
                    <th>Válido hasta</th>
                    <th>Cliente</th>
                    <th>Estado</th>
                    <th>Pedido</th>
                    <th class="numero">Total</th>
                    <th class="numero">Acciones</th>
                </tr>
                @foreach ($presupuestos as $pre)
                    <tr>
                        <td><a href="{{ route('presupuestos.show', $pre) }}" class="codigo">{!! resaltar($pre->numero, $buscar) !!}</a></td>
                        <td class="texto-gris">{{ $pre->fecha->format('d/m/Y') }}</td>
                        <td class="texto-gris">
                            <span class="dos-lineas">
                                {{ $pre->fechaValidez()->format('d/m/Y') }}
                                @if ($pre->haCaducado())
                                    <span class="aviso">Caducado</span>
                                @endif
                            </span>
                        </td>
                        <td>
                            <span class="dos-lineas">
                                @if ($pre->id_cliente)
                                    <a href="{{ route('clientes.show', $pre->id_cliente) }}" class="enlace-fuerte enlace-texto">{!! resaltar($pre->cliente_nombre, $buscar) !!}</a>
                                @else
                                    <span class="texto-fuerte">{!! resaltar($pre->cliente_nombre, $buscar) !!}</span>
                                    <span class="etiqueta-libre">No registrado</span>
                                @endif
                            </span>
                        </td>
                        <td><span class="estado estado-{{ $pre->estado }}">{{ $pre->textoEstado() }}</span></td>
                        <td>
                            @if ($pre->tienePedido())
                                <a href="{{ route('pedidos.show', $pre->pedido) }}" class="codigo">{{ $pre->pedido->numero }}</a>
                            @else
                                <span class="sin-dato">—</span>
                            @endif
                        </td>
                        <td class="numero"><b>{{ euros($pre->total) }}</b></td>
                        <td>
                            <div class="acciones">
                                <a href="{{ route('presupuestos.pdf', $pre) }}" target="_blank"
                                   class="boton boton-claro boton-pequeno"><x-icono nombre="descargar" :tam="15" /> PDF</a>
                                <a href="{{ route('presupuestos.show', $pre) }}" class="boton-icono"
                                   title="Ver" aria-label="Ver {{ $pre->numero }}"><x-icono nombre="ver" :tam="16" /></a>
                                @if ($pre->sePuedeEditar())
                                    <a href="{{ route('presupuestos.edit', [$pre, 'cargar' => 1]) }}" class="boton-icono"
                                       title="Editar" aria-label="Editar {{ $pre->numero }}"><x-icono nombre="editar" :tam="16" /></a>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach
            </table>
        </div>
    @endif

    <div class="panel-pie">
        <span>
            Mostrando <b>{{ $presupuestos->count() }}</b> presupuestos
            @if ($buscar != '')
                que contienen "<b>{{ $buscar }}</b>"
            @endif
        </span>
    </div>
</section>
@endsection

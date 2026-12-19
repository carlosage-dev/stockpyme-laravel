@extends('layouts.app')

@section('titulo', 'Pedidos')

@section('contenido')
<div class="titulo-pagina">
    <div>
        <p class="miga">Ventas &nbsp;/&nbsp; Pedidos</p>
        <h1>Pedidos de clientes</h1>
        <p class="subtitulo">Pedidos que vienen de un presupuesto aceptado o que se hacen directamente.</p>
    </div>
    <div class="botones-titulo">
        <a href="{{ route('pedidos.create') }}" class="boton"><x-icono nombre="mas" /> Nuevo pedido</a>
    </div>
</div>

@include('partes.mensajes')

@if ($hayBorrador)
    <div class="aviso-borrador">
        <x-icono nombre="editar" /> Tienes un pedido nuevo a medias sin guardar.
        <a href="{{ route('pedidos.create') }}" class="boton boton-claro">Continuar con él</a>
    </div>
@endif

{{-- RESUMEN --}}
<div class="tarjetas">
    <div class="tarjeta">
        <div class="tarjeta-cabecera"><span class="tarjeta-icono tarjeta-icono-ambar"><x-icono nombre="carrito" :tam="17" /></span> Pendientes de servir</div>
        <div class="tarjeta-cuerpo">
            <span class="tarjeta-numero">{{ $totalesEstado['pendiente'] + $totalesEstado['parcial'] }}</span>
            <span class="tarjeta-texto">{{ $totalesEstado['parcial'] }} {{ $totalesEstado['parcial'] == 1 ? 'servido' : 'servidos' }} solo en parte</span>
        </div>
    </div>
    <div class="tarjeta tarjeta-entrada">
        <div class="tarjeta-cabecera"><span class="tarjeta-icono"><x-icono nombre="check" :tam="17" /></span> Servidos</div>
        <div class="tarjeta-cuerpo">
            <span class="tarjeta-numero">{{ $totalesEstado['servido'] }}</span>
            <span class="tarjeta-texto">entregados completos</span>
        </div>
    </div>
    <div class="tarjeta">
        <div class="tarjeta-cabecera"><span class="tarjeta-icono"><x-icono nombre="euro" :tam="17" /></span> Importe en pedidos</div>
        <div class="tarjeta-cuerpo">
            <span class="tarjeta-numero">{{ euros($pedidos->sum('total')) }}</span>
            <span class="tarjeta-texto">suma de los {{ $pedidos->count() }} pedidos de la lista</span>
        </div>
    </div>
</div>

<section class="panel">
    <div class="panel-cabecera">
        <h2><x-icono nombre="carrito" :tam="19" /> Listado de pedidos</h2>
        <span class="contador-panel">{{ $pedidos->count() }}</span>

        {{-- BUSCADOR (GET: solo consulta). Se busca al pulsar Enter --}}
        <div class="panel-cabecera-extra">
            <form method="GET" action="{{ route('pedidos.index') }}" class="buscador">
                @if ($estado != '')
                    <input type="hidden" name="estado" value="{{ $estado }}">
                @endif
                <div class="campo-busqueda">
                    <x-icono nombre="buscar" />
                    <input type="search" name="buscar" placeholder="Buscar por número, cliente o NIF"
                           value="{{ $buscar }}" aria-label="Buscar pedidos">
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
            @foreach (['pendiente' => 'Pendientes', 'parcial' => 'Servidos en parte', 'servido' => 'Servidos', 'cancelado' => 'Cancelados'] as $valor => $texto)
                <a href="{{ request()->fullUrlWithQuery(['estado' => $valor]) }}" class="{{ $estado == $valor ? 'activa' : '' }}">
                    {{ $texto }} <span class="contador">{{ $totalesEstado[$valor] }}</span>
                </a>
            @endforeach
        </nav>
        @if ($buscar != '')
            <a href="{{ request()->fullUrlWithQuery(['buscar' => null]) }}" class="enlace-limpiar">Quitar búsqueda</a>
        @endif
    </div>

    @if ($pedidos->isEmpty())
        <div class="vacio">
            <p>No hay pedidos que coincidan.</p>
            <a href="{{ route('pedidos.index') }}">Ver todos</a>
        </div>
    @else
        <div class="tabla-scroll">
            <table class="tabla-fija tabla-pedidos">
                <tr>
                    <th>Número</th>
                    <th>Fecha</th>
                    <th>Cliente</th>
                    <th>Origen</th>
                    <th>Estado</th>
                    <th class="numero">Total</th>
                    <th class="numero">Acciones</th>
                </tr>
                @foreach ($pedidos as $ped)
                    <tr>
                        <td><a href="{{ route('pedidos.show', $ped) }}" class="codigo">{!! resaltar($ped->numero, $buscar) !!}</a></td>
                        <td class="texto-gris">{{ $ped->fecha->format('d/m/Y') }}</td>
                        <td>
                            <span class="dos-lineas">
                                @if ($ped->id_cliente)
                                    <a href="{{ route('clientes.show', $ped->id_cliente) }}" class="enlace-fuerte enlace-texto">{!! resaltar($ped->cliente_nombre, $buscar) !!}</a>
                                @else
                                    <span class="texto-fuerte">{!! resaltar($ped->cliente_nombre, $buscar) !!}</span>
                                    <span class="etiqueta-libre">No registrado</span>
                                @endif
                            </span>
                        </td>
                        <td>
                            @if ($ped->vieneDePresupuesto())
                                <a href="{{ route('presupuestos.show', $ped->id_presupuesto) }}" class="codigo">{{ $ped->presupuesto->numero }}</a>
                            @else
                                <span class="etiqueta-libre">Directo</span>
                            @endif
                        </td>
                        <td><span class="estado estado-{{ $ped->estado }}">{{ $ped->textoEstado() }}</span></td>
                        <td class="numero"><b>{{ euros($ped->total) }}</b></td>
                        <td>
                            <div class="acciones">
                                <a href="{{ route('pedidos.pdf', $ped) }}" target="_blank"
                                   class="boton boton-claro boton-pequeno"><x-icono nombre="descargar" :tam="15" /> PDF</a>
                                <a href="{{ route('pedidos.show', $ped) }}" class="boton-icono"
                                   title="Ver" aria-label="Ver {{ $ped->numero }}"><x-icono nombre="ver" :tam="16" /></a>
                                @if ($ped->sePuedeEditar())
                                    <a href="{{ route('pedidos.edit', [$ped, 'cargar' => 1]) }}" class="boton-icono"
                                       title="Editar" aria-label="Editar {{ $ped->numero }}"><x-icono nombre="editar" :tam="16" /></a>
                                @endif
                                @if ($ped->puedeServirse())
                                    <a href="{{ route('pedidos.servir', $ped) }}" class="boton-icono"
                                       title="Servir" aria-label="Servir {{ $ped->numero }}"><x-icono nombre="enviar" :tam="16" /></a>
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
            Mostrando <b>{{ $pedidos->count() }}</b> pedidos
            @if ($buscar != '')
                que contienen "<b>{{ $buscar }}</b>"
            @endif
        </span>
    </div>
</section>
@endsection

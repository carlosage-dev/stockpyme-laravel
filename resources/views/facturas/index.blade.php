@extends('layouts.app')

@section('titulo', 'Facturas')

@section('contenido')
<div class="titulo-pagina">
    <div>
        <p class="miga">Ventas &nbsp;/&nbsp; Facturas</p>
        <h1>Facturas</h1>
        <p class="subtitulo">Se crean desde un pedido servido. Aquí ves lo que te deben, lo que ya ha vencido y lo cobrado.</p>
    </div>
    <div class="botones-titulo">
        <a href="{{ route('pedidos.index', ['estado' => 'servido']) }}" class="boton boton-claro"><x-icono nombre="carrito" /> Pedidos servidos</a>
    </div>
</div>

@include('partes.mensajes')

{{-- RESUMEN (de todas las facturas, sin filtros) --}}
<div class="tarjetas">
    <div class="tarjeta">
        <div class="tarjeta-cabecera"><span class="tarjeta-icono tarjeta-icono-ambar"><x-icono nombre="calendario" :tam="17" /></span> Pendiente de cobro</div>
        <div class="tarjeta-cuerpo">
            <span class="tarjeta-numero">{{ euros($resumen['pendiente']) }}</span>
            <span class="tarjeta-texto">facturas sin cobrar (con las vencidas)</span>
        </div>
    </div>
    <div class="tarjeta {{ $resumen['num_vencidas'] > 0 ? 'tarjeta-salida' : '' }}">
        <div class="tarjeta-cabecera"><span class="tarjeta-icono"><x-icono nombre="alerta" :tam="17" /></span> Vencido</div>
        <div class="tarjeta-cuerpo">
            <span class="tarjeta-numero">{{ euros($resumen['vencido']) }}</span>
            <span class="tarjeta-texto">{{ $resumen['num_vencidas'] == 1 ? '1 factura ha pasado' : $resumen['num_vencidas'] . ' facturas han pasado' }} su fecha</span>
        </div>
    </div>
    <div class="tarjeta tarjeta-entrada">
        <div class="tarjeta-cabecera"><span class="tarjeta-icono"><x-icono nombre="euro" :tam="17" /></span> Facturado en {{ $resumen['nombre_mes'] }}</div>
        <div class="tarjeta-cuerpo">
            <span class="tarjeta-numero">{{ euros($resumen['mes']) }}</span>
            <span class="tarjeta-texto">{{ $resumen['num_mes'] == 1 ? '1 factura' : $resumen['num_mes'] . ' facturas' }} este mes</span>
        </div>
    </div>
</div>

<section class="panel">
    <div class="panel-cabecera">
        <h2><x-icono nombre="factura" :tam="19" /> Listado de facturas</h2>
        <span class="contador-panel">{{ $facturas->count() }}</span>

        {{-- BUSCADOR (GET: solo consulta). Se busca al pulsar Enter --}}
        <div class="panel-cabecera-extra">
            <form method="GET" action="{{ route('facturas.index') }}" class="buscador">
                @if ($estado != '')
                    <input type="hidden" name="estado" value="{{ $estado }}">
                @endif
                <div class="campo-busqueda">
                    <x-icono nombre="buscar" />
                    <input type="search" name="buscar" placeholder="Número, cliente, NIF o pedido"
                           value="{{ $buscar }}" aria-label="Buscar facturas">
                </div>
            </form>
        </div>
    </div>

    {{-- PESTAÑAS POR ESTADO --}}
    <div class="panel-barra">
        <nav class="pestanas" aria-label="Filtrar por estado">
            <a href="{{ request()->fullUrlWithQuery(['estado' => null]) }}" class="{{ $estado == '' ? 'activa' : '' }}">
                Todas <span class="contador">{{ array_sum($totalesEstado) }}</span>
            </a>
            @foreach (['pendiente' => 'Pendientes', 'vencida' => 'Vencidas', 'cobrada' => 'Cobradas'] as $valor => $texto)
                <a href="{{ request()->fullUrlWithQuery(['estado' => $valor]) }}" class="{{ $estado == $valor ? 'activa' : '' }}">
                    {{ $texto }} <span class="contador">{{ $totalesEstado[$valor] }}</span>
                </a>
            @endforeach
        </nav>
        @if ($buscar != '')
            <a href="{{ request()->fullUrlWithQuery(['buscar' => null]) }}" class="enlace-limpiar">Quitar búsqueda</a>
        @endif
    </div>

    @if ($facturas->isEmpty())
        <div class="vacio">
            @if (array_sum($totalesEstado) == 0 && $buscar == '')
                <p>Todavía no hay facturas.</p>
                Abre un pedido servido y pulsa "Crear factura".
            @else
                <p>No hay facturas que coincidan.</p>
                <a href="{{ route('facturas.index') }}">Ver todas</a>
            @endif
        </div>
    @else
        {{-- En pantallas estrechas la tabla se desliza de lado (en vez de aplastar las columnas) --}}
        <div class="tabla-scroll">
            <table class="tabla-fija tabla-facturas">
                <tr>
                    <th>Número</th>
                    <th>Fecha</th>
                    <th>Cliente</th>
                    <th>Vencimiento</th>
                    <th>Estado</th>
                    <th class="numero">Total</th>
                    <th class="numero">Acciones</th>
                </tr>
                @foreach ($facturas as $fac)
                    <tr>
                        {{-- Número de la factura y, debajo, el pedido del que sale --}}
                        <td>
                            <span class="dos-lineas">
                                <a href="{{ route('facturas.show', $fac) }}" class="codigo">{!! resaltar($fac->numero, $buscar) !!}</a>
                                <a href="{{ route('pedidos.show', $fac->id_pedido_cliente) }}" class="pedido-de-factura" title="Pedido del que sale">{!! resaltar($fac->pedido->numero, $buscar) !!}</a>
                            </span>
                        </td>
                        <td class="texto-gris">{{ $fac->fecha->format('d/m/Y') }}</td>
                        <td>
                            <span class="dos-lineas">
                                @if ($fac->id_cliente)
                                    <a href="{{ route('clientes.show', $fac->id_cliente) }}" class="enlace-fuerte enlace-texto">{!! resaltar($fac->cliente_nombre, $buscar) !!}</a>
                                @else
                                    <span class="texto-fuerte">{!! resaltar($fac->cliente_nombre, $buscar) !!}</span>
                                @endif
                                <small class="texto-gris">{!! resaltar($fac->cliente_nif, $buscar) !!}</small>
                            </span>
                        </td>
                        <td>
                            <span class="dos-lineas">
                                <span>{{ $fac->vencimiento->format('d/m/Y') }}</span>
                                @if ($fac->estaVencida())
                                    <small class="texto-rojo">hace {{ $fac->diasVencida() == 1 ? '1 día' : $fac->diasVencida() . ' días' }}</small>
                                @elseif ($fac->estaCobrada())
                                    <small class="texto-gris">cobrada el {{ $fac->fecha_cobro->format('d/m/Y') }}</small>
                                @endif
                            </span>
                        </td>
                        <td><span class="estado estado-{{ $fac->estadoVisible() }}">{{ $fac->textoEstado() }}</span></td>
                        <td class="numero"><b>{{ euros($fac->total) }}</b></td>
                        <td>
                            <div class="acciones">
                                <a href="{{ route('facturas.pdf', $fac) }}" target="_blank"
                                   class="boton boton-claro boton-pequeno"><x-icono nombre="descargar" :tam="15" /> PDF</a>
                                <a href="{{ route('facturas.show', $fac) }}" class="boton-icono"
                                   title="Ver" aria-label="Ver {{ $fac->numero }}"><x-icono nombre="ver" :tam="16" /></a>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </table>
        </div>
    @endif

    <div class="panel-pie">
        <span>
            Mostrando <b>{{ $facturas->count() }}</b> facturas
            @if ($buscar != '')
                que contienen "<b>{{ $buscar }}</b>"
            @endif
        </span>
    </div>
</section>
@endsection

@extends('layouts.app')

@section('titulo', 'Pedidos a proveedor')

@section('contenido')
<div class="titulo-pagina">
    <div>
        <p class="miga">Compras &nbsp;/&nbsp; Pedidos a proveedor</p>
        <h1>Pedidos a proveedor</h1>
        <p class="subtitulo">Lo que pides a tus proveedores para reponer el almacén. Se numeran PC-0001/año (pedido de compra).</p>
    </div>
    <div class="botones-titulo">
        <a href="{{ route('compras.create') }}" class="boton"><x-icono nombre="mas" /> Nuevo pedido</a>
    </div>
</div>

@include('partes.mensajes')

@if ($hayBorrador)
    <div class="aviso-borrador">
        <x-icono nombre="editar" /> Tienes un pedido a proveedor nuevo a medias sin guardar.
        <a href="{{ route('compras.create') }}" class="boton boton-claro">Continuar con él</a>
    </div>
@endif

{{-- RESUMEN --}}
<div class="tarjetas">
    <div class="tarjeta">
        <div class="tarjeta-cabecera"><span class="tarjeta-icono"><x-icono nombre="editar" :tam="17" /></span> Sin enviar</div>
        <div class="tarjeta-cuerpo">
            <span class="tarjeta-numero">{{ $totalesEstado['borrador'] }}</span>
            <span class="tarjeta-texto">borradores guardados</span>
        </div>
    </div>
    <div class="tarjeta">
        <div class="tarjeta-cabecera"><span class="tarjeta-icono tarjeta-icono-ambar"><x-icono nombre="camion" :tam="17" /></span> Esperando mercancía</div>
        <div class="tarjeta-cuerpo">
            <span class="tarjeta-numero">{{ $totalesEstado['enviado'] + $totalesEstado['parcial'] }}</span>
            <span class="tarjeta-texto">{{ euros($importeEsperando) }} pendientes de llegar</span>
        </div>
    </div>
    <div class="tarjeta">
        <div class="tarjeta-cabecera"><span class="tarjeta-icono"><x-icono nombre="euro" :tam="17" /></span> Importe en pedidos</div>
        <div class="tarjeta-cuerpo">
            <span class="tarjeta-numero">{{ euros($importeLista) }}</span>
            <span class="tarjeta-texto">suma de los {{ $pedidos->count() }} pedidos de la lista</span>
        </div>
    </div>
</div>

<section class="panel">
    <div class="panel-cabecera">
        <h2><x-icono nombre="lista" :tam="19" /> Listado de pedidos</h2>
        <span class="contador-panel">{{ $pedidos->count() }}</span>

        {{-- BUSCADOR (GET: solo consulta). Se busca al pulsar Enter --}}
        <div class="panel-cabecera-extra">
            <form method="GET" action="{{ route('compras.index') }}" class="buscador">
                @if ($estado != '')
                    <input type="hidden" name="estado" value="{{ $estado }}">
                @endif
                <div class="campo-busqueda">
                    <x-icono nombre="buscar" />
                    <input type="search" name="buscar" placeholder="Buscar por número, proveedor o CIF"
                           value="{{ $buscar }}" aria-label="Buscar pedidos a proveedor">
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
            @foreach (['borrador' => 'Borradores', 'enviado' => 'Enviados', 'parcial' => 'Recibidos en parte',
                       'recibido' => 'Recibidos', 'cerrado' => 'Cerrados', 'cancelado' => 'Cancelados'] as $valor => $texto)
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
            <p>No hay pedidos a proveedor que coincidan.</p>
            <a href="{{ route('compras.index') }}">Ver todos</a>
        </div>
    @else
        <div class="tabla-scroll">
            <table class="tabla-fija tabla-pedidos-proveedor">
                <tr>
                    <th>Número</th>
                    <th>Fecha</th>
                    <th>Proveedor</th>
                    <th>Estado</th>
                    <th class="numero">Total</th>
                    <th class="numero">Acciones</th>
                </tr>
                @foreach ($pedidos as $ped)
                    <tr>
                        <td><a href="{{ route('compras.show', $ped) }}" class="codigo">{!! resaltar($ped->numero, $buscar) !!}</a></td>
                        <td class="texto-gris">{{ $ped->fecha->format('d/m/Y') }}</td>
                        <td>
                            <span class="dos-lineas">
                                <a href="{{ route('proveedores.show', $ped->id_proveedor) }}" class="enlace-fuerte enlace-texto">{!! resaltar($ped->proveedor->nombre, $buscar) !!}</a>
                                <small class="texto-gris">{!! resaltar($ped->proveedor->cif, $buscar) !!}</small>
                            </span>
                        </td>
                        <td><span class="estado estado-{{ $ped->estado }}">{{ $ped->textoEstado() }}</span></td>
                        <td class="numero"><b>{{ euros($ped->total) }}</b></td>
                        <td>
                            <div class="acciones">
                                <a href="{{ route('compras.pdf', $ped) }}" target="_blank"
                                   class="boton boton-claro boton-pequeno"><x-icono nombre="descargar" :tam="15" /> PDF</a>
                                <a href="{{ route('compras.show', $ped) }}" class="boton-icono"
                                   title="Ver" aria-label="Ver {{ $ped->numero }}"><x-icono nombre="ver" :tam="16" /></a>
                                @if ($ped->esBorrador())
                                    <a href="{{ route('compras.edit', [$ped, 'cargar' => 1]) }}" class="boton-icono"
                                       title="Editar" aria-label="Editar {{ $ped->numero }}"><x-icono nombre="editar" :tam="16" /></a>
                                @endif
                                @if ($ped->esperandoMercancia())
                                    <a href="{{ route('compras.recibir', $ped) }}" class="boton-icono"
                                       title="Registrar recepción" aria-label="Registrar recepción de {{ $ped->numero }}"><x-icono nombre="recibir" :tam="16" /></a>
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

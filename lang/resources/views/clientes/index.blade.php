@extends('layouts.app')

@section('titulo', 'Clientes')

@section('contenido')
<div class="titulo-pagina">
    <div>
        <p class="miga">Ventas &nbsp;/&nbsp; Clientes</p>
        <h1>Clientes</h1>
        <p class="subtitulo">Empresas y particulares a los que haces presupuestos y pedidos.</p>
    </div>
    <div class="botones-titulo">
        <a href="{{ route('clientes.create') }}" class="boton"><x-icono nombre="mas" /> Nuevo cliente</a>
    </div>
</div>

@include('partes.mensajes')

<section class="panel">
    <div class="panel-cabecera">
        <h2><x-icono nombre="clientes" :tam="19" /> Listado de clientes</h2>
        <span class="contador-panel">{{ $clientes->count() }}</span>

        {{-- BUSCADOR (GET: solo consulta, no cambia nada). Se busca al pulsar Enter --}}
        <div class="panel-cabecera-extra">
            <form method="GET" action="{{ route('clientes.index') }}" class="buscador">
                @if ($tipo != '')
                    <input type="hidden" name="tipo" value="{{ $tipo }}">
                @endif
                <div class="campo-busqueda">
                    <x-icono nombre="buscar" />
                    <input type="search" name="buscar" placeholder="Nombre, NIF, email o teléfono"
                           value="{{ $buscar }}" aria-label="Buscar clientes">
                </div>
            </form>
        </div>
    </div>

    {{-- PESTAÑAS POR TIPO DE CLIENTE --}}
    <div class="panel-barra">
        <nav class="pestanas" aria-label="Filtrar por tipo">
            <a href="{{ request()->fullUrlWithQuery(['tipo' => null]) }}" class="{{ $tipo == '' ? 'activa' : '' }}">
                Todos <span class="contador">{{ $totalesTipo['empresa'] + $totalesTipo['particular'] }}</span>
            </a>
            <a href="{{ request()->fullUrlWithQuery(['tipo' => 'empresa']) }}" class="{{ $tipo == 'empresa' ? 'activa' : '' }}">
                <x-icono nombre="empresa" :tam="16" /> Empresas <span class="contador">{{ $totalesTipo['empresa'] }}</span>
            </a>
            <a href="{{ request()->fullUrlWithQuery(['tipo' => 'particular']) }}" class="{{ $tipo == 'particular' ? 'activa' : '' }}">
                <x-icono nombre="persona" :tam="16" /> Particulares <span class="contador">{{ $totalesTipo['particular'] }}</span>
            </a>
        </nav>
        @if ($buscar != '')
            <a href="{{ request()->fullUrlWithQuery(['buscar' => null]) }}" class="enlace-limpiar">Quitar búsqueda</a>
        @endif
    </div>

    @if ($clientes->isEmpty())
        <div class="vacio">
            <p>No hay clientes que coincidan.</p>
            <a href="{{ route('clientes.index') }}">Ver todos los clientes</a>
        </div>
    @else
        <div class="tabla-scroll">
            <table class="tabla-fija tabla-clientes">
                <tr>
                    <th>Nombre</th>
                    <th>NIF/CIF</th>
                    <th>Email</th>
                    <th>Teléfono</th>
                    <th class="numero">Presupuestos</th>
                    <th class="numero">Acciones</th>
                </tr>
                @foreach ($clientes as $cli)
                    <tr>
                        <td>
                            <span class="dos-lineas">
                                {{-- {!! !!} pinta HTML sin escapar: resaltar() ya escapa el texto y solo añade <mark> --}}
                                <a href="{{ route('clientes.show', $cli) }}" class="enlace-fuerte enlace-texto">{!! resaltar($cli->nombre, $buscar) !!}</a>
                                @if ($cli->esParticular())
                                    <span class="etiqueta-particular">Particular</span>
                                @else
                                    <span class="etiqueta-empresa">Empresa</span>
                                @endif
                            </span>
                        </td>
                        <td>
                            @if ($cli->nif)
                                <span class="codigo">{!! resaltar($cli->nif, $buscar) !!}</span>
                            @else
                                <small>-</small>
                            @endif
                        </td>
                        <td>{!! $cli->email ? resaltar($cli->email, $buscar) : '<small>-</small>' !!}</td>
                        <td>{!! $cli->telefono ? resaltar($cli->telefono, $buscar) : '<small>-</small>' !!}</td>
                        <td class="numero texto-fuerte">{{ $cli->presupuestos_count }}</td>
                        <td>
                            <div class="acciones">
                                <a href="{{ route('clientes.show', $cli) }}" class="boton boton-claro boton-pequeno"><x-icono nombre="ver" :tam="15" /> Ficha</a>
                                <a href="{{ route('clientes.edit', $cli) }}" class="boton-icono"
                                   title="Editar" aria-label="Editar {{ $cli->nombre }}"><x-icono nombre="editar" :tam="16" /></a>
                                <a href="{{ route('clientes.borrar', $cli) }}" class="boton-icono peligro"
                                   title="Borrar" aria-label="Borrar {{ $cli->nombre }}"><x-icono nombre="borrar" :tam="16" /></a>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </table>
        </div>
    @endif

    <div class="panel-pie">
        <span>
            Mostrando <b>{{ $clientes->count() }}</b> clientes
            @if ($buscar != '')
                que contienen "<b>{{ $buscar }}</b>"
            @endif
        </span>
    </div>
</section>
@endsection

@extends('layouts.app')

@section('titulo', 'Proveedores')

@section('contenido')
<div class="titulo-pagina">
    <div>
        <p class="miga">Compras &nbsp;/&nbsp; Proveedores</p>
        <h1>Proveedores</h1>
        <p class="subtitulo">Las empresas a las que compras la mercancía. Cada producto puede tener su proveedor habitual.</p>
    </div>
    <div class="botones-titulo">
        <a href="{{ route('proveedores.create') }}" class="boton"><x-icono nombre="mas" /> Nuevo proveedor</a>
    </div>
</div>

@include('partes.mensajes')

<section class="panel">
    <div class="panel-cabecera">
        <h2><x-icono nombre="camion" :tam="19" /> Listado de proveedores</h2>
        <span class="contador-panel">{{ $proveedores->count() }}</span>

        {{-- BUSCADOR (GET: solo consulta, no cambia nada). Se busca al pulsar Enter --}}
        <div class="panel-cabecera-extra">
            <form method="GET" action="{{ route('proveedores.index') }}" class="buscador">
                <div class="campo-busqueda">
                    <x-icono nombre="buscar" />
                    <input type="search" name="buscar" placeholder="Nombre, CIF, contacto o teléfono"
                           value="{{ $buscar }}" aria-label="Buscar proveedores">
                </div>
            </form>
        </div>
    </div>

    @if ($buscar != '')
        <div class="panel-barra">
            <span>Proveedores que contienen "<b>{{ $buscar }}</b>"</span>
            <a href="{{ route('proveedores.index') }}" class="enlace-limpiar">Quitar búsqueda</a>
        </div>
    @endif

    @if ($proveedores->isEmpty())
        <div class="vacio">
            <p>No hay proveedores que coincidan.</p>
            <a href="{{ route('proveedores.index') }}">Ver todos los proveedores</a>
        </div>
    @else
        <div class="tabla-scroll">
            <table class="tabla-fija tabla-proveedores">
                <tr>
                    <th>Nombre</th>
                    <th>CIF/NIF</th>
                    <th>Email</th>
                    <th>Teléfono</th>
                    <th class="numero">Productos</th>
                    <th class="numero">Pedidos</th>
                    <th class="numero">Acciones</th>
                </tr>
                @foreach ($proveedores as $prov)
                    <tr>
                        <td>
                            <span class="dos-lineas">
                                {{-- {!! !!} pinta HTML sin escapar: resaltar() ya escapa el texto y solo añade <mark> --}}
                                <a href="{{ route('proveedores.show', $prov) }}" class="enlace-fuerte enlace-texto">{!! resaltar($prov->nombre, $buscar) !!}</a>
                                @if ($prov->contacto)
                                    <small class="texto-gris"><x-icono nombre="persona" :tam="13" /> {!! resaltar($prov->contacto, $buscar) !!}</small>
                                @endif
                            </span>
                        </td>
                        <td><span class="codigo">{!! resaltar($prov->cif, $buscar) !!}</span></td>
                        <td>{!! $prov->email ? resaltar($prov->email, $buscar) : '<small>-</small>' !!}</td>
                        <td>{!! $prov->telefono ? resaltar($prov->telefono, $buscar) : '<small>-</small>' !!}</td>
                        <td class="numero texto-fuerte">{{ $prov->productos_count }}</td>
                        <td class="numero texto-fuerte">{{ $prov->pedidos_count }}</td>
                        <td>
                            <div class="acciones">
                                <a href="{{ route('proveedores.show', $prov) }}" class="boton boton-claro boton-pequeno"><x-icono nombre="ver" :tam="15" /> Ficha</a>
                                <a href="{{ route('proveedores.edit', $prov) }}" class="boton-icono"
                                   title="Editar" aria-label="Editar {{ $prov->nombre }}"><x-icono nombre="editar" :tam="16" /></a>
                                <a href="{{ route('proveedores.borrar', $prov) }}" class="boton-icono peligro"
                                   title="Borrar" aria-label="Borrar {{ $prov->nombre }}"><x-icono nombre="borrar" :tam="16" /></a>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </table>
        </div>
    @endif

    <div class="panel-pie">
        <span>Mostrando <b>{{ $proveedores->count() }}</b> proveedores</span>
    </div>
</section>
@endsection

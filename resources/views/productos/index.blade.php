@extends('layouts.app')

@section('titulo', 'Productos')

@section('contenido')
@php
    $esAdmin = auth()->user()->esAdmin();
@endphp

<div class="titulo-pagina">
    <div>
        <p class="miga">Inventario &nbsp;/&nbsp; Productos</p>
        <h1>Inventario de productos</h1>
        <p class="subtitulo">Busca, filtra por categoría y vigila los productos que bajan del stock mínimo.</p>
    </div>
    <div class="botones-titulo">
        <a href="{{ route('productos.exportar') }}" class="boton boton-claro"><x-icono nombre="excel" /> Exportar a Excel</a>
        {{-- Crear, cambiar o importar productos: solo administradores --}}
        @if ($esAdmin)
            <a href="{{ route('importar') }}" class="boton boton-claro"><x-icono nombre="subir" /> Importar Excel</a>
            <a href="{{ route('productos.create') }}" class="boton"><x-icono nombre="mas" /> Nuevo producto</a>
        @endif
    </div>
</div>

@include('partes.mensajes')

{{-- AVISO: productos de la lista por debajo del mínimo --}}
@if (count($bajoMinimo) > 0)
    <div class="banner-aviso" role="status">
        <span class="banner-icono"><x-icono nombre="alerta" /></span>
        <div>
            <div class="banner-titulo">
                {{ count($bajoMinimo) == 1 ? '1 producto está' : count($bajoMinimo) . ' productos están' }} por debajo del stock mínimo
            </div>
            <div class="banner-texto">
                {{ implode(', ', $codigosBajoMinimo) }}.
                @if (!$esAdmin)
                    Avisa al encargado de compras.
                @elseif ($bajoMinimoSinProveedor > 0)
                    {{ $bajoMinimoSinProveedor }} sin proveedor habitual: asígnaselo al editar el producto.
                @endif
            </div>
        </div>
        {{-- Un botón por proveedor (solo admin): prepara el pedido con sus productos bajo mínimo --}}
        @if ($esAdmin && count($proveedoresBajoMinimo) > 0)
            <div class="banner-acciones">
                @foreach ($proveedoresBajoMinimo as $idProveedor => $fila)
                    <a href="{{ route('compras.create', ['bajo_minimo' => $idProveedor]) }}" class="boton boton-claro boton-pequeno">
                        <x-icono nombre="carrito" :tam="15" /> Pedir a {{ $fila['nombre'] }} ({{ $fila['productos'] }})
                    </a>
                @endforeach
            </div>
        @endif
    </div>
@endif

<section class="panel">
    <div class="panel-cabecera">
        <h2><x-icono nombre="paquete" :tam="19" /> Catálogo de productos</h2>
        <span class="contador-panel">{{ $productos->count() }}</span>

        {{-- BUSCADOR (GET: solo consulta, no cambia nada). Se busca al pulsar Enter --}}
        <div class="panel-cabecera-extra">
            <form method="GET" action="{{ route('productos.index') }}" class="buscador">
                @if ($categoria != '')
                    <input type="hidden" name="categoria" value="{{ $categoria }}">
                @endif
                <div class="campo-busqueda">
                    <x-icono nombre="buscar" />
                    <input type="search" name="buscar" placeholder="Buscar por código o nombre…"
                           value="{{ $buscar }}" aria-label="Buscar productos">
                </div>
            </form>
        </div>
    </div>

    {{-- PESTAÑAS POR CATEGORÍA. fullUrlWithQuery() = la dirección actual cambiando solo "categoria"
         (con null se quita de la URL) --}}
    <div class="panel-barra">
        <nav class="pestanas" aria-label="Filtrar por categoría">
            <a href="{{ request()->fullUrlWithQuery(['categoria' => null]) }}" class="{{ $categoria == '' ? 'activa' : '' }}">
                Todas <span class="contador">{{ $totalProductos }}</span>
            </a>
            @foreach ($categorias as $cat)
                <a href="{{ request()->fullUrlWithQuery(['categoria' => $cat->id_categoria]) }}"
                   class="{{ $categoria == $cat->id_categoria ? 'activa' : '' }}">
                    {{ $cat->nombre }} <span class="contador">{{ $cuantosPorCategoria[$cat->id_categoria] ?? 0 }}</span>
                </a>
            @endforeach
            <a href="{{ request()->fullUrlWithQuery(['categoria' => 'sin']) }}" class="{{ $categoria == 'sin' ? 'activa' : '' }}">
                Sin categoría <span class="contador">{{ $totalSinCategoria }}</span>
            </a>
        </nav>
        @if ($buscar != '')
            <a href="{{ request()->fullUrlWithQuery(['buscar' => null]) }}" class="enlace-limpiar">Quitar búsqueda</a>
        @endif
    </div>

    @if ($productos->isEmpty())
        <div class="vacio">
            <p>No hay productos que coincidan.</p>
            <a href="{{ route('productos.index') }}">Ver todos los productos</a>
        </div>
    @else
        {{-- En pantallas estrechas la tabla se desliza de lado (en vez de aplastar las columnas) --}}
        <div class="tabla-scroll">
            <table class="tabla-fija tabla-productos">
                <tr>
                    <th>Código</th>
                    <th>Nombre</th>
                    <th>Categoría</th>
                    <th class="numero">PVP</th>
                    <th>Stock</th>
                    <th class="numero">Mínimo</th>
                    <th>Estado</th>
                    <th class="numero">Acciones</th>
                </tr>
                @foreach ($productos as $pro)
                    <tr class="{{ $pro->estaBajoMinimo() ? 'bajo-minimo' : '' }}">
                        {{-- {!! !!} pinta el HTML de <mark> sin escaparlo: resaltar() ya escapa el texto --}}
                        <td><span class="codigo">{!! resaltar($pro->codigo, $buscar) !!}</span></td>
                        <td class="texto-fuerte">{!! resaltar($pro->nombre, $buscar) !!}</td>
                        <td>
                            @if ($pro->categoria)
                                <span class="etiqueta-categoria">{{ $pro->categoria->nombre }}</span>
                            @else
                                <small>Sin categoría</small>
                            @endif
                        </td>
                        <td class="numero texto-fuerte">{{ euros($pro->precio_venta) }}</td>
                        <td>
                            <div class="stock">
                                <b>{{ $pro->stock }}</b>
                                <span class="barra-stock"><span style="width: {{ $pro->porcentajeStock() }}%"></span></span>
                            </div>
                        </td>
                        <td class="numero texto-gris">{{ $pro->stock_minimo }}</td>
                        <td>
                            @if ($pro->estaBajoMinimo())
                                <span class="aviso">Bajo mínimo</span>
                            @else
                                <span class="estado estado-correcto">Correcto</span>
                            @endif
                        </td>
                        <td>
                            <div class="acciones">
                                {{-- FOTO: el botón guarda en data-* la dirección de la foto y el título;
                                     js/fotos.js la abre encima de la página al pulsarlo --}}
                                @if ($pro->foto)
                                    <button type="button" class="boton-icono boton-foto"
                                            data-foto="{{ route('productos.foto', [$pro, 'v' => basename($pro->foto)]) }}"
                                            data-titulo="{{ $pro->codigo }} · {{ $pro->nombre }}"
                                            title="Ver foto" aria-label="Ver la foto de {{ $pro->codigo }}"><x-icono nombre="camara" :tam="16" /></button>
                                @else
                                    <span class="boton-icono sin-foto" title="Sin foto" aria-label="{{ $pro->codigo }} no tiene foto"><x-icono nombre="camara" :tam="16" /></span>
                                @endif
                                @if ($esAdmin)
                                    <a href="{{ route('productos.edit', $pro) }}" class="boton boton-claro boton-pequeno"><x-icono nombre="editar" :tam="15" /> Editar</a>
                                @endif
                                <a href="{{ route('movimientos.index', ['buscar' => $pro->codigo]) }}" class="boton-icono"
                                   title="Ver movimientos" aria-label="Ver movimientos de {{ $pro->codigo }}"><x-icono nombre="movimientos" :tam="16" /></a>
                                @if ($esAdmin)
                                    <a href="{{ route('productos.borrar', $pro) }}" class="boton-icono peligro"
                                       title="Borrar" aria-label="Borrar {{ $pro->codigo }}"><x-icono nombre="borrar" :tam="16" /></a>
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
            Mostrando <b>{{ $productos->count() }}</b> productos
            @if ($buscar != '')
                que contienen "<b>{{ $buscar }}</b>"
            @endif
            @if (count($bajoMinimo) > 0)
                · <b class="texto-rojo">{{ count($bajoMinimo) }} bajo mínimo</b>
            @endif
        </span>
    </div>
</section>

{{-- VISOR DE FOTOS: un <dialog> que js/fotos.js abre con showModal().
     Con showModal() el navegador lo pone ENCIMA de todo y oscurece el fondo (::backdrop, en estilos.css);
     se cierra con la X, con la tecla Esc o pulsando fuera de la foto --}}
<dialog id="visor-foto" class="visor-foto" aria-labelledby="visor-titulo">
    <button type="button" class="visor-cerrar" title="Cerrar (Esc)" aria-label="Cerrar la foto"><x-icono nombre="cerrar" :tam="20" /></button>
    <figure>
        <img id="visor-imagen" src="" alt="">
        <figcaption id="visor-titulo"></figcaption>
    </figure>
</dialog>
<script src="{{ asset('js/fotos.js') }}"></script>
@endsection

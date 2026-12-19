@extends('layouts.app')

@section('titulo', 'Movimientos de stock')

@section('contenido')
@php
    $tipo = old('tipo', 'entrada');
    $buscar = $filtros['buscar'];
    // Para el enlace de exportar: los filtros que están puestos (los vacíos no se ponen)
    $filtrosUrl = array_filter([
        'buscar' => $filtros['buscar'], 'categoria' => $filtros['categoria'],
        'desde' => $filtros['desde'], 'hasta' => $filtros['hasta'],
    ]);
@endphp

<div class="titulo-pagina">
    <div>
        <p class="miga">Inventario &nbsp;/&nbsp; Movimientos</p>
        <h1>Entradas y salidas de stock</h1>
        <p class="subtitulo">Cada movimiento actualiza el stock del producto al momento.</p>
    </div>
    <div class="botones-titulo">
        @if ($movimientos->isNotEmpty())
            {{-- Descarga en Excel TODOS los movimientos que cumplen los filtros (la tabla solo enseña los últimos) --}}
            <a href="{{ route('movimientos.exportar', $filtrosUrl) }}" class="boton boton-claro"
               title="Descarga todos los movimientos que cumplen los filtros puestos"><x-icono nombre="excel" /> Exportar a Excel</a>
        @endif
        <a href="{{ route('productos.index') }}" class="boton boton-claro"><x-icono nombre="paquete" /> Ver productos</a>
    </div>
</div>

@include('partes.mensajes')

{{-- SUGERENCIAS DE PRODUCTOS: las usan los dos buscadores de esta página (atributo list="lista-productos") --}}
<datalist id="lista-productos">
    @foreach ($productos as $pro)
        <option value="{{ $pro->codigo }} | {{ $pro->nombre }} (stock: {{ $pro->stock }})"></option>
    @endforeach
</datalist>

{{-- ===================== RESUMEN DE LO QUE SE ESTÁ VIENDO ===================== --}}
<div class="tarjetas">
    <div class="tarjeta">
        <div class="tarjeta-cabecera"><span class="tarjeta-icono"><x-icono nombre="movimientos" :tam="17" /></span> Movimientos</div>
        <div class="tarjeta-cuerpo">
            <span class="tarjeta-numero">{{ $movimientos->count() }}</span>
            <span class="tarjeta-texto">{{ $filtros['hayFiltros'] ? 'Encontrados con los filtros' : 'Últimos movimientos' }}</span>
        </div>
    </div>
    <div class="tarjeta tarjeta-entrada">
        <div class="tarjeta-cabecera"><span class="tarjeta-icono"><x-icono nombre="flecha-arriba" :tam="17" /></span> Unidades que entran</div>
        <div class="tarjeta-cuerpo">
            <span class="tarjeta-numero">+{{ $totalEntradas }}</span>
            <span class="tarjeta-texto">{{ $numEntradas }} {{ $numEntradas == 1 ? 'entrada' : 'entradas' }}</span>
        </div>
    </div>
    <div class="tarjeta tarjeta-salida">
        <div class="tarjeta-cabecera"><span class="tarjeta-icono"><x-icono nombre="flecha-abajo" :tam="17" /></span> Unidades que salen</div>
        <div class="tarjeta-cuerpo">
            <span class="tarjeta-numero">−{{ $totalSalidas }}</span>
            <span class="tarjeta-texto">{{ $numSalidas }} {{ $numSalidas == 1 ? 'salida' : 'salidas' }}</span>
        </div>
    </div>
</div>

{{-- ===================== REGISTRAR MOVIMIENTO ===================== --}}
<form method="POST" action="{{ route('movimientos.store') }}" class="panel">
    @csrf
    <div class="panel-cabecera">
        <h2><x-icono nombre="mas" :tam="19" /> Registrar movimiento</h2>
        <div class="panel-cabecera-extra">
            <span class="nota-obligatorios">Los campos con <b class="obligatorio">*</b> son obligatorios</span>
        </div>
    </div>

    <div class="panel-cuerpo rejilla-movimiento">
        <div class="campo">
            <label for="producto">Producto <span class="obligatorio">*</span></label>
            <input type="text" name="producto" id="producto" list="lista-productos" autocomplete="off"
                   placeholder="Escribe código o descripción y elige de la lista" value="{{ old('producto') }}">
        </div>

        {{-- Tipo: dos opciones radio con aspecto de botones unidos (la elegida se colorea) --}}
        <div class="campo">
            <span class="etiqueta-campo">Tipo <span class="obligatorio">*</span></span>
            <div class="segmentado" role="radiogroup" aria-label="Tipo de movimiento">
                <label class="opcion-entrada">
                    <input type="radio" name="tipo" value="entrada" @checked($tipo == 'entrada')>
                    <x-icono nombre="flecha-arriba" :tam="16" /> Entrada
                </label>
                <label class="opcion-salida">
                    <input type="radio" name="tipo" value="salida" @checked($tipo == 'salida')>
                    <x-icono nombre="flecha-abajo" :tam="16" /> Salida
                </label>
            </div>
        </div>

        <div class="campo">
            <label for="cantidad">Cantidad <span class="obligatorio">*</span></label>
            <input type="text" name="cantidad" id="cantidad" inputmode="numeric" value="{{ old('cantidad') }}">
        </div>
        <div class="campo">
            <label for="observaciones">Observaciones</label>
            <input type="text" name="observaciones" id="observaciones" maxlength="255"
                   placeholder="Ej: Pedido proveedor, venta, recuento..." value="{{ old('observaciones') }}">
        </div>
    </div>

    <div class="panel-pie">
        <span class="chip-info"><x-icono nombre="info" :tam="16" /> Ej: escribe "cable" y te saldrán todos los cables con su stock</span>
        <div class="botones">
            <a href="{{ route('movimientos.index') }}" class="boton boton-claro">Limpiar</a>
            <button type="submit" class="boton"><x-icono nombre="guardar" :tam="17" /> Guardar movimiento</button>
        </div>
    </div>
</form>

{{-- ===================== CONSULTAR MOVIMIENTOS ===================== --}}
<section class="panel">
    <div class="panel-cabecera">
        <h2><x-icono nombre="movimientos" :tam="19" /> Historial de movimientos</h2>
        <span class="contador-panel">{{ $movimientos->count() }}</span>
    </div>

    @if (count($filtros['errores']) > 0)
        <div class="panel-barra">
            <div class="error">
                <x-icono nombre="alerta" />
                <ul>
                    @foreach ($filtros['errores'] as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    {{-- FILTROS CON RANGO DE FECHAS (GET: solo consulta) --}}
    <div class="panel-barra">
        <form method="GET" action="{{ route('movimientos.index') }}" class="filtros">
            @if ($filtros['categoria'] != '')
                <input type="hidden" name="categoria" value="{{ $filtros['categoria'] }}">
            @endif
            <div class="campo campo-ancho">
                <label for="buscar">Producto</label>
                <div class="campo-busqueda">
                    <x-icono nombre="buscar" />
                    <input type="search" name="buscar" id="buscar" list="lista-productos"
                           placeholder="Código o descripción" value="{{ $buscar }}">
                </div>
            </div>
            <div class="campo">
                <label for="desde">Desde</label>
                <input type="date" name="desde" id="desde" value="{{ $filtros['desde'] }}">
            </div>
            <div class="campo">
                <label for="hasta">Hasta</label>
                <input type="date" name="hasta" id="hasta" value="{{ $filtros['hasta'] }}">
            </div>
            <button type="submit" class="boton boton-suave boton-filtro"><x-icono nombre="filtro" :tam="16" /> Filtrar</button>
            @if ($filtros['hayFiltros'])
                <a href="{{ route('movimientos.index') }}" class="enlace-limpiar">Quitar filtros</a>
            @endif
        </form>
    </div>

    {{-- PESTAÑAS POR CATEGORÍA --}}
    <div class="panel-barra">
        <nav class="pestanas" aria-label="Filtrar por categoría">
            <a href="{{ request()->fullUrlWithQuery(['categoria' => null]) }}" class="{{ $filtros['categoria'] == '' ? 'activa' : '' }}">Todas</a>
            @foreach ($categorias as $cat)
                <a href="{{ request()->fullUrlWithQuery(['categoria' => $cat->id_categoria]) }}"
                   class="{{ $filtros['categoria'] == $cat->id_categoria ? 'activa' : '' }}">{{ $cat->nombre }}</a>
            @endforeach
            <a href="{{ request()->fullUrlWithQuery(['categoria' => 'sin']) }}" class="{{ $filtros['categoria'] == 'sin' ? 'activa' : '' }}">Sin categoría</a>
        </nav>
    </div>

    @if ($movimientos->isEmpty())
        <div class="vacio">
            <p>No hay movimientos con esos filtros.</p>
            <a href="{{ route('movimientos.index') }}">Ver los últimos movimientos</a>
        </div>
    @else
        <div class="tabla-scroll">
            <table class="tabla-fija tabla-movimientos">
                <tr>
                    <th>Fecha</th>
                    <th>Producto</th>
                    <th>Tipo</th>
                    <th class="numero">Cantidad</th>
                    <th>Observaciones</th>
                    <th>Usuario</th>
                </tr>
                @foreach ($movimientos as $mov)
                    <tr>
                        <td>
                            <span class="dos-lineas">
                                <span class="texto-fuerte">{{ $mov->fecha->format('d/m/Y') }}</span>
                                <small>{{ $mov->fecha->format('H:i') }}</small>
                            </span>
                        </td>
                        <td>
                            <span class="dos-lineas">
                                <span class="texto-fuerte">{!! resaltar($mov->producto->nombre, $buscar) !!}</span>
                                <span class="codigo">{!! resaltar($mov->producto->codigo, $buscar) !!}</span>
                            </span>
                        </td>
                        <td>
                            @if ($mov->tipo == 'entrada')
                                <span class="tipo-entrada">Entrada</span>
                            @else
                                <span class="tipo-salida">Salida</span>
                            @endif
                        </td>
                        <td class="numero">
                            @if ($mov->tipo == 'entrada')
                                <b class="texto-verde">+{{ $mov->cantidad }}</b>
                            @else
                                <b class="texto-rojo">−{{ $mov->cantidad }}</b>
                            @endif
                        </td>
                        <td class="texto-gris">{{ $mov->observaciones }}</td>
                        <td>
                            @if ($mov->usuario)
                                <span class="usuario-fila">
                                    <span class="avatar-mini">{{ $mov->usuario->iniciales() }}</span>
                                    {{ $mov->usuario->nombre }}
                                </span>
                            @else
                                <small>-</small>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </table>
        </div>
    @endif
</section>
@endsection

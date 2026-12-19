@extends('layouts.app')

@section('titulo', 'Inicio')

@section('contenido')
<div class="titulo-pagina">
    <div>
        <p class="miga">General &nbsp;/&nbsp; Inicio</p>
        <h1>Hola, {{ auth()->user()->nombre }}</h1>
        <p class="subtitulo">Así están hoy el almacén y las ventas.</p>
    </div>
</div>

@include('partes.mensajes')

<!-- TARJETAS DE RESUMEN -->
<div class="tarjetas">
    <div class="tarjeta {{ $bajoMinimo->count() > 0 ? 'tarjeta-salida' : 'tarjeta-entrada' }}">
        <div class="tarjeta-cabecera"><span class="tarjeta-icono"><x-icono nombre="alerta" :tam="17" /></span> Bajo el stock mínimo</div>
        <div class="tarjeta-cuerpo">
            <span class="tarjeta-numero">{{ $bajoMinimo->count() }}</span>
            <span class="tarjeta-texto">de {{ $totalProductos }} productos</span>
        </div>
    </div>
    <div class="tarjeta">
        <div class="tarjeta-cabecera"><span class="tarjeta-icono"><x-icono nombre="carrito" :tam="17" /></span> Pedidos por servir</div>
        <div class="tarjeta-cuerpo">
            <span class="tarjeta-numero">{{ $pedidosPorServir->count() }}</span>
            <span class="tarjeta-texto">{{ euros($pedidosPorServir->sum('total')) }} en total</span>
        </div>
    </div>
    <div class="tarjeta">
        <div class="tarjeta-cabecera"><span class="tarjeta-icono tarjeta-icono-ambar"><x-icono nombre="factura" :tam="17" /></span> Pendiente de cobro</div>
        <div class="tarjeta-cuerpo">
            <span class="tarjeta-numero">{{ euros($facturasPendientes->sum('total')) }}</span>
            {{-- trans_choice elige el singular o el plural según el número --}}
            <span class="tarjeta-texto">{{ trans_choice('{0} ninguna factura sin cobrar|{1} 1 factura sin cobrar|[2,*] :count facturas sin cobrar', $facturasPendientes->count()) }}</span>
        </div>
    </div>
</div>

<!-- PRODUCTOS BAJO MÍNIMO -->
<section class="panel">
    <div class="panel-cabecera">
        <h2><x-icono nombre="paquete" :tam="19" /> Productos que hay que reponer</h2>
        <span class="contador-panel">{{ $bajoMinimo->count() }}</span>
        <div class="panel-cabecera-extra">
            <a href="{{ route('productos.index') }}" class="boton boton-claro boton-pequeno">Ver productos</a>
        </div>
    </div>

    @if ($bajoMinimo->isEmpty())
        <div class="vacio">
            <p>Todo en orden</p>
            Ningún producto está por debajo de su stock mínimo.
        </div>
    @else
        <div class="tabla-scroll">
            <table class="tabla-fija tabla-inicio-stock">
                <tr>
                    <th>Código</th>
                    <th>Producto</th>
                    <th class="numero">Stock</th>
                    <th class="numero">Mínimo</th>
                    <th class="numero">Faltan</th>
                </tr>
                @foreach ($bajoMinimo as $producto)
                    <tr>
                        <td><span class="codigo">{{ $producto->codigo }}</span></td>
                        <td class="texto-fuerte">{{ $producto->nombre }}</td>
                        <td class="numero stock-bajo">{{ $producto->stock }}</td>
                        <td class="numero texto-gris">{{ $producto->stock_minimo }}</td>
                        <td class="numero">{{ $producto->stock_minimo - $producto->stock }}</td>
                    </tr>
                @endforeach
            </table>
        </div>
    @endif
</section>

<!-- ÚLTIMOS MOVIMIENTOS -->
<section class="panel">
    <div class="panel-cabecera">
        <h2><x-icono nombre="movimientos" :tam="19" /> Últimos movimientos de stock</h2>
        <div class="panel-cabecera-extra">
            <a href="{{ route('movimientos.index') }}" class="boton boton-claro boton-pequeno">Ver todos</a>
        </div>
    </div>

    @if ($ultimosMovimientos->isEmpty())
        <div class="vacio"><p>Todavía no hay movimientos</p></div>
    @else
        <div class="tabla-scroll">
            <table class="tabla-fija tabla-inicio-movimientos">
                <tr>
                    <th>Fecha</th>
                    <th>Producto</th>
                    <th>Tipo</th>
                    <th class="numero">Unidades</th>
                    <th>Observaciones</th>
                    <th>Usuario</th>
                </tr>
                @foreach ($ultimosMovimientos as $mov)
                    <tr>
                        <td class="texto-gris">{{ $mov->fecha->format('d/m/Y H:i') }}</td>
                        <td>
                            <span class="codigo">{{ $mov->producto->codigo }}</span><br>
                            {{ $mov->producto->nombre }}
                        </td>
                        <td>
                            @if ($mov->tipo == 'entrada')
                                <span class="tipo-entrada">Entrada</span>
                            @else
                                <span class="tipo-salida">Salida</span>
                            @endif
                        </td>
                        <td class="numero texto-fuerte">{{ $mov->tipo == 'entrada' ? '+' : '−' }}{{ $mov->cantidad }}</td>
                        <td class="texto-gris">{{ $mov->observaciones }}</td>
                        {{-- ?-> : si el usuario se borró, $mov->usuario es null y no da error --}}
                        <td>{{ $mov->usuario?->nombre ?? '—' }}</td>
                    </tr>
                @endforeach
            </table>
        </div>
    @endif
</section>
@endsection

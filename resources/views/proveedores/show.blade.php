@extends('layouts.app')

@section('titulo', $proveedor->nombre)

@section('contenido')
<div class="titulo-pagina">
    <div>
        <p class="miga">Compras &nbsp;/&nbsp; <a href="{{ route('proveedores.index') }}">Proveedores</a> &nbsp;/&nbsp; Ficha</p>
        <h1>{{ $proveedor->nombre }}</h1>
        <p class="subtitulo">Proveedor desde el {{ $proveedor->fecha_alta->format('d/m/Y') }}</p>
    </div>
    <div class="botones-titulo">
        <a href="{{ route('proveedores.edit', $proveedor) }}" class="boton boton-claro"><x-icono nombre="editar" :tam="16" /> Editar</a>
        <a href="{{ route('proveedores.borrar', $proveedor) }}" class="boton boton-borrar"><x-icono nombre="borrar" :tam="16" /> Borrar</a>
        <a href="{{ route('compras.create', ['proveedor' => $proveedor->id_proveedor]) }}" class="boton"><x-icono nombre="mas" /> Nuevo pedido</a>
    </div>
</div>

@include('partes.mensajes')

{{-- AVISO: productos suyos por debajo del mínimo, con botón para preparar el pedido --}}
@if ($bajoMinimo > 0)
    <div class="banner-aviso" role="status">
        <span class="banner-icono"><x-icono nombre="alerta" /></span>
        <div>
            <div class="banner-titulo">{{ $bajoMinimo == 1 ? '1 producto suyo está' : $bajoMinimo . ' productos suyos están' }} por debajo del stock mínimo</div>
            <div class="banner-texto">Prepara un pedido con ellos: la cantidad se calcula sola y la puedes cambiar antes de guardar.</div>
        </div>
        <a href="{{ route('compras.create', ['bajo_minimo' => $proveedor->id_proveedor]) }}" class="boton boton-claro a-la-derecha"><x-icono nombre="carrito" :tam="16" /> Pedir lo que falta</a>
    </div>
@endif

{{-- RESUMEN --}}
<div class="tarjetas">
    <div class="tarjeta">
        <div class="tarjeta-cabecera"><span class="tarjeta-icono"><x-icono nombre="lista" :tam="17" /></span> Pedidos</div>
        <div class="tarjeta-cuerpo">
            <span class="tarjeta-numero">{{ $pedidos->count() }}</span>
            <span class="tarjeta-texto">pedidos hechos a este proveedor</span>
        </div>
    </div>
    <div class="tarjeta">
        <div class="tarjeta-cabecera"><span class="tarjeta-icono tarjeta-icono-ambar"><x-icono nombre="camion" :tam="17" /></span> Esperando mercancía</div>
        <div class="tarjeta-cuerpo">
            <span class="tarjeta-numero">{{ $esperandoMercancia }}</span>
            <span class="tarjeta-texto">pedidos enviados sin recibir del todo</span>
        </div>
    </div>
    <div class="tarjeta">
        <div class="tarjeta-cabecera"><span class="tarjeta-icono"><x-icono nombre="paquete" :tam="17" /></span> Productos</div>
        <div class="tarjeta-cuerpo">
            <span class="tarjeta-numero">{{ $productos->count() }}</span>
            <span class="tarjeta-texto">lo tienen como proveedor habitual</span>
        </div>
    </div>
</div>

{{-- DATOS DEL PROVEEDOR --}}
<section class="panel">
    <div class="panel-cabecera">
        <h2><x-icono nombre="camion" :tam="19" /> Datos del proveedor</h2>
    </div>
    <div class="panel-cuerpo">
        <dl class="datos-ficha">
            <dt>CIF / NIF</dt>
            <dd><span class="codigo">{{ $proveedor->cif }}</span></dd>
            <dt>Contacto</dt>
            <dd>{!! $proveedor->contacto ? e($proveedor->contacto) : '<small>-</small>' !!}</dd>
            <dt>Email</dt>
            <dd>{!! $proveedor->email ? e($proveedor->email) : '<small>-</small>' !!}</dd>
            <dt>Teléfono</dt>
            <dd>{!! $proveedor->telefono ? e($proveedor->telefono) : '<small>-</small>' !!}</dd>
            <dt>Dirección</dt>
            <dd>{!! $proveedor->direccion ? e($proveedor->direccion) : '<small>-</small>' !!}</dd>
        </dl>
    </div>
</section>

{{-- PEDIDOS --}}
<section class="panel">
    <div class="panel-cabecera">
        <h2><x-icono nombre="lista" :tam="19" /> Pedidos</h2>
        <span class="contador-panel">{{ $pedidos->count() }}</span>
    </div>
    @if ($pedidos->isEmpty())
        <div class="vacio"><p>Todavía no le has hecho ningún pedido.</p></div>
    @else
        <table>
            <tr>
                <th>Número</th>
                <th>Fecha</th>
                <th>Estado</th>
                <th class="numero">Total</th>
            </tr>
            @foreach ($pedidos as $ped)
                <tr>
                    <td><a href="{{ route('compras.show', $ped) }}" class="codigo">{{ $ped->numero }}</a></td>
                    <td class="texto-gris">{{ $ped->fecha->format('d/m/Y') }}</td>
                    <td><span class="estado estado-{{ $ped->estado }}">{{ $ped->textoEstado() }}</span></td>
                    <td class="numero"><b>{{ euros($ped->total) }}</b></td>
                </tr>
            @endforeach
        </table>
    @endif
</section>

{{-- PRODUCTOS QUE NOS SUMINISTRA --}}
<section class="panel">
    <div class="panel-cabecera">
        <h2><x-icono nombre="paquete" :tam="19" /> Productos que le compras</h2>
        <span class="contador-panel">{{ $productos->count() }}</span>
    </div>
    @if ($productos->isEmpty())
        <div class="vacio"><p>Ningún producto lo tiene como proveedor habitual.</p>Se elige al crear o editar un producto.</div>
    @else
        <table>
            <tr>
                <th>Código</th>
                <th>Nombre</th>
                <th class="numero">Precio compra</th>
                <th class="numero">Stock</th>
                <th class="numero">Mínimo</th>
                <th>Estado</th>
            </tr>
            @foreach ($productos as $pro)
                <tr class="{{ $pro->estaBajoMinimo() ? 'bajo-minimo' : '' }}">
                    <td><span class="codigo">{{ $pro->codigo }}</span></td>
                    <td class="texto-fuerte">{{ $pro->nombre }}</td>
                    <td class="numero">{{ euros($pro->precio_compra) }}</td>
                    <td class="numero"><b class="{{ $pro->estaBajoMinimo() ? 'texto-rojo' : '' }}">{{ $pro->stock }}</b></td>
                    <td class="numero texto-gris">{{ $pro->stock_minimo }}</td>
                    <td>
                        @if ($pro->estaBajoMinimo())
                            <span class="aviso">Bajo mínimo</span>
                        @else
                            <span class="estado estado-correcto">Correcto</span>
                        @endif
                    </td>
                </tr>
            @endforeach
        </table>
    @endif
</section>
@endsection

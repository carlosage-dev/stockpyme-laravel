@extends('layouts.app')

@section('titulo', $cliente->nombre)

@section('contenido')
<div class="titulo-pagina">
    <div>
        <p class="miga">Ventas &nbsp;/&nbsp; <a href="{{ route('clientes.index') }}">Clientes</a> &nbsp;/&nbsp; Ficha</p>
        <h1>
            {{ $cliente->nombre }}
            @if ($cliente->esParticular())
                <span class="etiqueta-particular"><x-icono nombre="persona" :tam="14" /> Particular</span>
            @else
                <span class="etiqueta-empresa"><x-icono nombre="empresa" :tam="14" /> Empresa</span>
            @endif
        </h1>
        <p class="subtitulo">Cliente desde el {{ $cliente->fecha_alta->format('d/m/Y') }}</p>
    </div>
    <div class="botones-titulo">
        <a href="{{ route('clientes.edit', $cliente) }}" class="boton boton-claro"><x-icono nombre="editar" :tam="16" /> Editar</a>
        <a href="{{ route('clientes.borrar', $cliente) }}" class="boton boton-borrar"><x-icono nombre="borrar" :tam="16" /> Borrar</a>
        {{-- Empiezan el documento con este cliente ya puesto --}}
        <a href="{{ route('pedidos.create', ['cliente' => $cliente->id_cliente]) }}" class="boton boton-claro"><x-icono nombre="carrito" :tam="16" /> Nuevo pedido</a>
        <a href="{{ route('presupuestos.create', ['cliente' => $cliente->id_cliente]) }}" class="boton"><x-icono nombre="mas" /> Nuevo presupuesto</a>
    </div>
</div>

@include('partes.mensajes')

{{-- RESUMEN --}}
<div class="tarjetas">
    <div class="tarjeta">
        <div class="tarjeta-cabecera"><span class="tarjeta-icono"><x-icono nombre="documento" :tam="17" /></span> Presupuestos</div>
        <div class="tarjeta-cuerpo">
            <span class="tarjeta-numero">{{ $presupuestos->count() }}</span>
            <span class="tarjeta-texto">{{ $presupuestosAbiertos }} esperando respuesta</span>
        </div>
    </div>
    <div class="tarjeta tarjeta-entrada">
        <div class="tarjeta-cabecera"><span class="tarjeta-icono"><x-icono nombre="carrito" :tam="17" /></span> Pedidos</div>
        <div class="tarjeta-cuerpo">
            <span class="tarjeta-numero">{{ $pedidos->count() }}</span>
            <span class="tarjeta-texto">pedidos de este cliente</span>
        </div>
    </div>
    <div class="tarjeta tarjeta-entrada">
        <div class="tarjeta-cabecera"><span class="tarjeta-icono"><x-icono nombre="euro" :tam="17" /></span> Importe en pedidos</div>
        <div class="tarjeta-cuerpo">
            <span class="tarjeta-numero">{{ euros($importePedidos) }}</span>
            <span class="tarjeta-texto">sin contar los cancelados</span>
        </div>
    </div>
</div>

{{-- DATOS DEL CLIENTE --}}
<section class="panel">
    <div class="panel-cabecera">
        <h2><x-icono nombre="persona" :tam="19" /> Datos del cliente</h2>
    </div>
    <div class="panel-cuerpo">
        <dl class="datos-ficha">
            <dt>NIF / CIF</dt>
            <dd>
                @if ($cliente->nif)
                    <span class="codigo">{{ $cliente->nif }}</span>
                @else
                    <small>Sin NIF</small>
                @endif
            </dd>
            <dt>Email</dt>
            <dd>{!! $cliente->email ? e($cliente->email) : '<small>-</small>' !!}</dd>
            <dt>Teléfono</dt>
            <dd>{!! $cliente->telefono ? e($cliente->telefono) : '<small>-</small>' !!}</dd>
            <dt>Dirección</dt>
            <dd>{!! $cliente->direccion ? e($cliente->direccion) : '<small>-</small>' !!}</dd>
            <dt>Cliente desde</dt>
            <dd>{{ $cliente->fecha_alta->format('d/m/Y') }}</dd>
        </dl>
    </div>
</section>

{{-- PEDIDOS --}}
<section class="panel">
    <div class="panel-cabecera">
        <h2><x-icono nombre="carrito" :tam="19" /> Pedidos</h2>
        <span class="contador-panel">{{ $pedidos->count() }}</span>
    </div>
    @if ($pedidos->isEmpty())
        <div class="vacio"><p>Este cliente todavía no tiene pedidos.</p></div>
    @else
        <table>
            <tr>
                <th>Número</th>
                <th>Fecha</th>
                <th>Origen</th>
                <th>Estado</th>
                <th class="numero">Total</th>
            </tr>
            @foreach ($pedidos as $ped)
                <tr>
                    <td><a href="{{ route('pedidos.show', $ped) }}" class="codigo">{{ $ped->numero }}</a></td>
                    <td class="texto-gris">{{ $ped->fecha->format('d/m/Y') }}</td>
                    <td>
                        @if ($ped->vieneDePresupuesto())
                            <a href="{{ route('presupuestos.show', $ped->id_presupuesto) }}" class="codigo">{{ $ped->presupuesto->numero }}</a>
                        @else
                            <span class="etiqueta-libre">Directo</span>
                        @endif
                    </td>
                    <td><span class="estado estado-{{ $ped->estado }}">{{ $ped->textoEstado() }}</span></td>
                    <td class="numero"><b>{{ euros($ped->total) }}</b></td>
                </tr>
            @endforeach
        </table>
    @endif
</section>

{{-- FACTURAS --}}
<section class="panel">
    <div class="panel-cabecera">
        <h2><x-icono nombre="factura" :tam="19" /> Facturas</h2>
        <span class="contador-panel">{{ $facturas->count() }}</span>
        @if ($pendienteCobro > 0)
            <div class="panel-cabecera-extra">
                <span class="texto-fuerte">Pendiente de cobro: {{ euros($pendienteCobro) }}</span>
            </div>
        @endif
    </div>
    @if ($facturas->isEmpty())
        <div class="vacio"><p>Este cliente todavía no tiene facturas.</p></div>
    @else
        <table>
            <tr>
                <th>Número</th>
                <th>Fecha</th>
                <th>Pedido</th>
                <th>Vencimiento</th>
                <th>Estado</th>
                <th class="numero">Total</th>
            </tr>
            @foreach ($facturas as $fac)
                <tr>
                    <td><a href="{{ route('facturas.show', $fac) }}" class="codigo">{{ $fac->numero }}</a></td>
                    <td class="texto-gris">{{ $fac->fecha->format('d/m/Y') }}</td>
                    <td><a href="{{ route('pedidos.show', $fac->id_pedido_cliente) }}" class="codigo">{{ $fac->pedido->numero }}</a></td>
                    <td class="texto-gris">{{ $fac->vencimiento->format('d/m/Y') }}</td>
                    <td><span class="estado estado-{{ $fac->estadoVisible() }}">{{ $fac->textoEstado() }}</span></td>
                    <td class="numero"><b>{{ euros($fac->total) }}</b></td>
                </tr>
            @endforeach
        </table>
    @endif
</section>

{{-- PRESUPUESTOS --}}
<section class="panel">
    <div class="panel-cabecera">
        <h2><x-icono nombre="documento" :tam="19" /> Presupuestos</h2>
        <span class="contador-panel">{{ $presupuestos->count() }}</span>
    </div>
    @if ($presupuestos->isEmpty())
        <div class="vacio"><p>Este cliente todavía no tiene presupuestos.</p></div>
    @else
        <table>
            <tr>
                <th>Número</th>
                <th>Fecha</th>
                <th>Válido hasta</th>
                <th>Estado</th>
                <th>Pedido</th>
                <th class="numero">Total</th>
            </tr>
            @foreach ($presupuestos as $pre)
                <tr>
                    <td><a href="{{ route('presupuestos.show', $pre) }}" class="codigo">{{ $pre->numero }}</a></td>
                    <td class="texto-gris">{{ $pre->fecha->format('d/m/Y') }}</td>
                    <td class="texto-gris">
                        {{ $pre->fechaValidez()->format('d/m/Y') }}
                        @if ($pre->haCaducado())
                            <span class="aviso">Caducado</span>
                        @endif
                    </td>
                    <td><span class="estado estado-{{ $pre->estado }}">{{ $pre->textoEstado() }}</span></td>
                    <td>
                        @if ($pre->tienePedido())
                            <a href="{{ route('pedidos.show', $pre->pedido) }}" class="codigo">{{ $pre->pedido->numero }}</a>
                        @elseif ($pre->estado == 'aceptado')
                            <small>Sin enviar</small>
                        @else
                            <span class="sin-dato">—</span>
                        @endif
                    </td>
                    <td class="numero"><b>{{ euros($pre->total) }}</b></td>
                </tr>
            @endforeach
        </table>
    @endif
</section>
@endsection

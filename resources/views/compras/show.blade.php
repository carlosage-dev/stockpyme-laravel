@extends('layouts.app')

@section('titulo', 'Pedido ' . $pedido->numero)

@section('contenido')
<div class="titulo-pagina">
    <div>
        <p class="miga">Compras &nbsp;/&nbsp; <a href="{{ route('compras.index') }}">Pedidos a proveedor</a> &nbsp;/&nbsp; {{ $pedido->numero }}</p>
        <h1>
            Pedido <span class="codigo">{{ $pedido->numero }}</span>
            <span class="estado estado-{{ $pedido->estado }}">{{ $pedido->textoEstado() }}</span>
        </h1>
        <p class="subtitulo">{{ $pedido->proveedor->nombre }} · {{ $pedido->fecha->format('d/m/Y') }} · {{ euros($pedido->total) }}</p>
    </div>
    <div class="botones-titulo">
        {{-- PDF: target="_blank" lo abre en una pestaña nueva --}}
        <a href="{{ route('compras.pdf', $pedido) }}" target="_blank" class="boton boton-claro"><x-icono nombre="documento" :tam="16" /> Ver PDF</a>
        <a href="{{ route('compras.pdf', [$pedido, 'descargar' => 1]) }}" class="boton boton-claro"><x-icono nombre="descargar" :tam="16" /> Descargar</a>
        @if ($pedido->esBorrador())
            <a href="{{ route('compras.borrar', $pedido) }}" class="boton boton-borrar"><x-icono nombre="borrar" :tam="16" /> Borrar</a>
            <a href="{{ route('compras.edit', [$pedido, 'cargar' => 1]) }}" class="boton boton-claro"><x-icono nombre="editar" :tam="16" /> Editar</a>
            {{-- Cambia datos: va por POST (formulario con su token CSRF), no con un enlace --}}
            <form method="POST" action="{{ route('compras.enviar', $pedido) }}" class="form-en-linea">
                @csrf
                <button type="submit" class="boton boton-exito"><x-icono nombre="enviar" :tam="16" /> Marcar como enviado</button>
            </form>
        @endif
        @if ($pedido->puedeCancelarse())
            <a href="{{ route('compras.cancelar', $pedido) }}" class="boton boton-borrar"><x-icono nombre="prohibido" :tam="16" /> Cancelar pedido</a>
        @endif
        @if ($pedido->puedeCerrarse())
            <a href="{{ route('compras.cerrar', $pedido) }}" class="boton boton-claro"><x-icono nombre="archivar" :tam="16" /> Cerrar con faltas</a>
        @endif
        @if ($pedido->esperandoMercancia())
            <a href="{{ route('compras.recibir', $pedido) }}" class="boton boton-exito"><x-icono nombre="recibir" :tam="16" /> Registrar recepción</a>
        @endif
    </div>
</div>

@include('partes.mensajes')

@if ($hayCambiosSinGuardar)
    <div class="aviso-borrador">
        <x-icono nombre="editar" /> Tienes cambios sin guardar en este pedido.
        <a href="{{ route('compras.edit', $pedido) }}" class="boton boton-claro">Seguir editando</a>
    </div>
@endif

{{-- EN QUÉ PUNTO ESTÁ EL PEDIDO --}}
<div class="barra-estado">
    @switch($pedido->estado)
        @case('borrador')
            <x-icono nombre="editar" :tam="17" /> Borrador: todavía no se lo has mandado al proveedor.
            <small>Descarga el PDF, mándaselo (por correo, por ejemplo) y pulsa "Marcar como enviado". Después ya no se podrá editar.</small>
            @break
        @case('enviado')
            <x-icono nombre="camion" :tam="17" /> Enviado al proveedor: esperando la mercancía.
            <small>Cuando llegue, pulsa "Registrar recepción" y entrará en el stock. Si el proveedor no lo va a servir, cancélalo.</small>
            @break
        @case('parcial')
            <x-icono nombre="camion" :tam="17" /> Recibido en parte: faltan {{ $pedido->unidadesPendientes() }} unidades por llegar.
            <small>Registra la recepción cuando llegue el resto. Si ya no va a llegar, ciérralo con faltas.</small>
            @break
        @case('recibido')
            <x-icono nombre="check" :tam="17" /> Recibido: todo lo pedido ha entrado en el stock.
            @break
        @case('cerrado')
            <x-icono nombre="archivar" :tam="17" /> Cerrado con faltas: lo recibido entró en el stock y lo que faltaba ya no se espera.
            @break
        @default
            <x-icono nombre="prohibido" :tam="17" /> Cancelado: no llegó nada y el stock no cambió.
    @endswitch
</div>

{{-- CABECERA: proveedor y datos del documento --}}
<section class="panel">
    <div class="panel-cabecera">
        <h2><x-icono nombre="lista" :tam="19" /> Datos del pedido</h2>
    </div>
    <div class="panel-cuerpo cabecera-documento">
        <div class="datos-cliente">
            <h4 class="titulo-bloque">Proveedor</h4>
            <strong><a href="{{ route('proveedores.show', $pedido->proveedor) }}">{{ $pedido->proveedor->nombre }}</a></strong><br>
            <span class="codigo">{{ $pedido->proveedor->cif }}</span><br>
            @if ($pedido->proveedor->contacto)
                Contacto: {{ $pedido->proveedor->contacto }}<br>
            @endif
            @if ($pedido->proveedor->direccion)
                {{ $pedido->proveedor->direccion }}<br>
            @endif
            @if ($pedido->proveedor->email)
                {{ $pedido->proveedor->email }}<br>
            @endif
            {{ $pedido->proveedor->telefono }}
        </div>
        <div>
            <h4 class="titulo-bloque">Documento</h4>
            <dl class="datos-ficha">
                <dt>Fecha</dt>
                <dd>{{ $pedido->fecha->format('d/m/Y') }}</dd>
                <dt>Creado</dt>
                <dd>{{ $pedido->fecha_creacion->format('d/m/Y H:i') }}</dd>
            </dl>
        </div>
    </div>
</section>

{{-- LÍNEAS (solo lectura): además de lo pedido, cuánto ha llegado ya --}}
<section class="panel">
    <div class="panel-cabecera">
        <h2><x-icono nombre="paquete" :tam="19" /> Líneas</h2>
        <span class="contador-panel">{{ $pedido->lineas->count() }}</span>
    </div>
    @include('documentos.lineas', ['lineas' => $pedido->lineas, 'conRecibido' => true])
    <div class="panel-cuerpo zona-totales">
        @include('documentos.totales')
    </div>
    @if ($pedido->condiciones)
        <div class="condiciones">
            <h4 class="titulo-bloque">Condiciones</h4>
            <p>{!! nl2br(e($pedido->condiciones)) !!}</p>
        </div>
    @endif
</section>

{{-- RECEPCIONES: cada entrada de stock hecha con este pedido (movimientos con id_pedido_proveedor) --}}
@if ($entradas->isNotEmpty())
    <section class="panel">
        <div class="panel-cabecera">
            <h2><x-icono nombre="recibir" :tam="19" /> Recepciones</h2>
            <span class="contador-panel">{{ $entradas->count() }}</span>
        </div>
        <div class="tabla-scroll">
            <table class="tabla-fija tabla-recepciones">
                <tr>
                    <th>Fecha</th>
                    <th>Producto</th>
                    <th class="numero">Unidades</th>
                    <th>Usuario</th>
                    <th>Observaciones</th>
                </tr>
                @foreach ($entradas as $mov)
                    <tr>
                        <td class="texto-gris">{{ $mov->fecha->format('d/m/Y H:i') }}</td>
                        <td>
                            <span class="codigo">{{ $mov->producto->codigo }}</span>
                            <span class="texto-fuerte">{{ $mov->producto->nombre }}</span>
                        </td>
                        <td class="numero texto-verde"><b>+{{ $mov->cantidad }}</b></td>
                        <td>{{ $mov->usuario?->nombre }}</td>
                        <td class="texto-gris">{{ $mov->observaciones }}</td>
                    </tr>
                @endforeach
            </table>
        </div>
    </section>
@endif
@endsection

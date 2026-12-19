@extends('layouts.app')

{{--
    EDITOR COMÚN para presupuestos, pedidos de cliente y pedidos a proveedor. El controlador prepara $editor con lo que cambia:
      documento   => "presupuesto", "pedido" o "pedido a proveedor" (se usa en los textos)
      numero      => null al crear uno nuevo; "PTTO-0001/2026" al editar
      accion      => a dónde se envía el formulario (store para uno nuevo, update al editar)
      urlVolver / textoVolver => el botón "Volver"
      conValidez  => true si se pide la validez en días (solo presupuestos)
    Y además: $borrador (el documento a medias, de la sesión), $totales, $productos y $clientes o $proveedores (sugerencias).
    En un pedido a proveedor ($esCompra): se elige un proveedor en vez de un cliente y no hay líneas libres.
--}}
@php
    $editando = $editor['numero'] != null;
    $documento = $editor['documento'];
    $lineas = $borrador['lineas'];
    $esCompra = \App\Documentos\Editor::esCompra($borrador);
@endphp

@section('titulo', $editando ? "Editar $documento {$editor['numero']}" : "Nuevo $documento")

@section('contenido')
<div class="titulo-pagina">
    <div>
        <p class="miga">
            @if ($esCompra)
                Compras &nbsp;/&nbsp; <a href="{{ route('compras.index') }}">Pedidos a proveedor</a>
            @elseif ($documento == 'presupuesto')
                Ventas &nbsp;/&nbsp; <a href="{{ route('presupuestos.index') }}">Presupuestos</a>
            @else
                Ventas &nbsp;/&nbsp;
                <a href="{{ route('pedidos.index') }}">Pedidos</a>
            @endif
            &nbsp;/&nbsp; {{ $editando ? 'Editar' : 'Nuevo' }}
        </p>
        @if ($editando)
            <h1>Editar {{ $documento }} <span class="codigo">{{ $editor['numero'] }}</span> <span class="estado estado-borrador">Cambios sin guardar</span></h1>
        @else
            <h1>Nuevo {{ $documento }} <span class="estado estado-borrador">Sin guardar</span></h1>
        @endif
        <p class="subtitulo">Elige el {{ $esCompra ? 'proveedor' : 'cliente' }}, rellena los datos y añade las líneas. No se guarda nada hasta que pulses "Guardar".</p>
    </div>
    <div class="botones-titulo">
        <a href="{{ $editor['urlVolver'] }}" class="boton boton-claro"><x-icono nombre="volver" :tam="16" /> {{ $editor['textoVolver'] }}</a>
    </div>
</div>

{{-- Aviso al llegar desde "Pedir lo que falta" (productos bajo mínimo) --}}
@if (session('ok'))
    <div class="ok ancho-editor"><x-icono nombre="check" /> {{ session('ok') }}</div>
@endif

@if ($errors->any())
    <div class="error ancho-editor">
        <x-icono nombre="alerta" />
        <ul>
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

{{-- UN SOLO FORMULARIO para todo el documento. Cada botón envía su "accion" (name="accion" value="...")
     y el controlador guarda primero todo lo escrito y después hace lo que pide el botón --}}
<form method="POST" action="{{ $editor['accion'] }}" class="editor-documento ancho-editor">
    @csrf
    @if ($editando)
        @method('PUT')
    @endif

    {{-- Botón invisible y PRIMERO del formulario: es el que "pulsa" el navegador al dar a Enter
         en un campo de texto. Sin él, Enter pulsaría el primer botón que encuentre (¡quizá un "Quitar"!) --}}
    <button type="submit" name="accion" value="intro" class="boton-intro" tabindex="-1">Intro</button>

    @if ($esCompra)
    <!-- ===================== 1. PROVEEDOR (pedidos a proveedor) ===================== -->
    <section class="panel" id="proveedor">
        <div class="panel-cabecera">
            <h2><span class="paso">1</span> Proveedor</h2>
        </div>

        <div class="panel-cuerpo">
            @if ($borrador['id_proveedor'])
                <div class="cliente-elegido">
                    <div>
                        <strong>{{ $borrador['proveedor_nombre'] }}</strong>
                        <span class="etiqueta-empresa"><x-icono nombre="camion" :tam="14" /> Proveedor</span><br>
                        <small>
                            {{ $borrador['proveedor_cif'] }}
                            {{ $borrador['proveedor_contacto'] != '' ? ' · ' . $borrador['proveedor_contacto'] : '' }}
                            {{ $borrador['proveedor_email'] != '' ? ' · ' . $borrador['proveedor_email'] : '' }}
                        </small>
                    </div>
                    <button type="submit" name="accion" value="cambiar_proveedor" class="boton boton-claro boton-pequeno"><x-icono nombre="recalcular" :tam="15" /> Cambiar proveedor</button>
                </div>
            @else
                {{-- A un proveedor solo se le pide si está registrado (el pedido se enlaza con él) --}}
                <div class="fila-anadir">
                    <div class="campo-busqueda campo-flexible">
                        <x-icono nombre="buscar" />
                        <input type="text" name="buscar_proveedor" list="lista-proveedores" autocomplete="off"
                               placeholder="Busca el proveedor por nombre o CIF" value="{{ old('buscar_proveedor') }}">
                    </div>
                    <button type="submit" name="accion" value="elegir_proveedor" class="boton boton-suave boton-alto">Usar este proveedor</button>
                </div>
                <p class="separador-o">¿No está en la lista? Dalo de alta en <a href="{{ route('proveedores.create') }}">Proveedores</a> (este pedido no se pierde)</p>
            @endif
        </div>
    </section>
    @else
    <!-- ===================== 1. CLIENTE ===================== -->
    <section class="panel" id="cliente">
        <div class="panel-cabecera">
            <h2><span class="paso">1</span> Cliente</h2>
        </div>

        <div class="panel-cuerpo">
            @if ($borrador['id_cliente'])
                {{-- Cliente registrado: sus datos se copian y no se editan aquí --}}
                <div class="cliente-elegido">
                    <div>
                        <strong>{{ $borrador['cliente_nombre'] }}</strong>
                        <span class="etiqueta-empresa"><x-icono nombre="check" :tam="14" /> Cliente registrado</span><br>
                        <small>
                            {{ $borrador['cliente_nif'] != '' ? $borrador['cliente_nif'] . ' · ' : '' }}
                            {{ $borrador['cliente_direccion'] }}
                            {{ $borrador['cliente_email'] != '' ? ' · ' . $borrador['cliente_email'] : '' }}
                        </small>
                    </div>
                    <button type="submit" name="accion" value="cambiar_cliente" class="boton boton-claro boton-pequeno"><x-icono nombre="recalcular" :tam="15" /> Cambiar cliente</button>
                </div>
            @else
                <div class="fila-anadir">
                    <div class="campo-busqueda campo-flexible">
                        <x-icono nombre="buscar" />
                        <input type="text" name="buscar_cliente" list="lista-clientes" autocomplete="off"
                               placeholder="Busca un cliente registrado por nombre o NIF" value="{{ old('buscar_cliente') }}">
                    </div>
                    <button type="submit" name="accion" value="elegir_cliente" class="boton boton-suave boton-alto">Usar este cliente</button>
                </div>

                <p class="separador-o">o escribe los datos de un cliente que no está registrado</p>

                <div class="rejilla-campos">
                    <div class="campo">
                        <span class="etiqueta-campo">Tipo</span>
                        <div class="opciones-radio">
                            <label><input type="radio" name="cliente_tipo" value="particular" @checked($borrador['cliente_tipo'] == 'particular')> <x-icono nombre="persona" :tam="16" /> Particular</label>
                            <label><input type="radio" name="cliente_tipo" value="empresa" @checked($borrador['cliente_tipo'] == 'empresa')> <x-icono nombre="empresa" :tam="16" /> Empresa</label>
                        </div>
                    </div>
                    <div class="campo">
                        <label for="cliente_nombre">Nombre <span class="obligatorio">*</span></label>
                        <input type="text" name="cliente_nombre" id="cliente_nombre" maxlength="150" placeholder="Ej: Cliente de mostrador"
                               value="{{ $borrador['cliente_nombre'] }}">
                    </div>
                    <div class="campo">
                        <label for="cliente_nif">NIF / CIF</label>
                        <input type="text" name="cliente_nif" id="cliente_nif" maxlength="15" value="{{ $borrador['cliente_nif'] }}">
                    </div>
                    <div class="campo">
                        <label for="cliente_telefono">Teléfono</label>
                        <input type="text" name="cliente_telefono" id="cliente_telefono" maxlength="20" value="{{ $borrador['cliente_telefono'] }}">
                    </div>
                    <div class="campo">
                        <label for="cliente_email">Email</label>
                        <input type="text" name="cliente_email" id="cliente_email" maxlength="150" value="{{ $borrador['cliente_email'] }}">
                    </div>
                    <div class="campo">
                        <label for="cliente_direccion">Dirección</label>
                        <input type="text" name="cliente_direccion" id="cliente_direccion" maxlength="255" value="{{ $borrador['cliente_direccion'] }}">
                    </div>
                </div>

                {{-- El aviso para registrar al cliente --}}
                <label class="aviso-registrar">
                    <input type="checkbox" name="registrar_cliente" value="1" @checked($borrador['registrar_cliente'])>
                    <x-icono nombre="alerta" :tam="17" />
                    <span>Este cliente no está en la base de datos. <strong>Guardarlo también en Clientes</strong> al guardar el {{ $documento }}</span>
                </label>
            @endif
        </div>
    </section>
    @endif

    <!-- ===================== 2. DATOS DEL DOCUMENTO ===================== -->
    <section class="panel">
        <div class="panel-cabecera">
            <h2><span class="paso">2</span> Datos del {{ $documento }}</h2>
        </div>
        <div class="panel-cuerpo rejilla-campos">
            <div class="campo">
                <label for="fecha">Fecha <span class="obligatorio">*</span></label>
                <input type="date" name="fecha" id="fecha" value="{{ $borrador['fecha'] }}">
            </div>
            @if ($editor['conValidez'])
                <div class="campo">
                    <label for="validez_dias">Válido durante (días) <span class="obligatorio">*</span></label>
                    <input type="text" name="validez_dias" id="validez_dias" inputmode="numeric" value="{{ $borrador['validez_dias'] }}">
                </div>
            @endif
            <div class="campo campo-completo">
                <label for="condiciones">Condiciones (forma de pago, plazo de entrega...)</label>
                <textarea name="condiciones" id="condiciones" rows="2">{{ $borrador['condiciones'] }}</textarea>
            </div>
        </div>
    </section>

    <!-- ===================== 3. LÍNEAS ===================== -->
    <section class="panel" id="lineas">
        <div class="panel-cabecera">
            <h2><span class="paso">3</span> Líneas</h2>
            <span class="contador-panel">{{ count($lineas) }}</span>
        </div>

        @if (count($lineas) == 0)
            <div class="vacio"><p>Todavía no hay líneas.</p>Añade {{ $esCompra ? 'productos' : 'productos, líneas libres' }} u observaciones aquí abajo.</div>
        @else
            <table class="tabla-lineas">
                <tr>
                    <th>#</th>
                    <th>Código</th>
                    <th>Descripción</th>
                    <th class="numero">Cantidad</th>
                    <th class="numero">Precio €</th>
                    <th class="numero">Dto %</th>
                    <th class="numero">Importe</th>
                    <th></th>
                </tr>
                {{-- name="cantidad[2]": PHP lo recibe como un array con la posición de cada línea --}}
                @foreach ($lineas as $i => $linea)
                    <tr class="{{ $linea['tipo'] == 'observacion' ? 'fila-observacion' : '' }}">
                        <td class="texto-gris">{{ $i + 1 }}</td>
                        @if ($linea['tipo'] == 'observacion')
                            <td><span class="etiqueta-observacion">Nota</span></td>
                            <td colspan="5" class="celda-ancha">
                                <input type="text" name="descripcion[{{ $i }}]" maxlength="255" class="campo-descripcion" value="{{ $linea['descripcion'] }}"
                                       aria-label="Texto de la línea {{ $i + 1 }}">
                            </td>
                        @else
                            <td>
                                @if ($linea['tipo'] == 'producto')
                                    <span class="codigo">{{ $linea['codigo'] }}</span>
                                @else
                                    <span class="etiqueta-libre">Libre</span>
                                @endif
                            </td>
                            <td class="celda-ancha"><input type="text" name="descripcion[{{ $i }}]" maxlength="255" class="campo-descripcion"
                                       value="{{ $linea['descripcion'] }}" aria-label="Descripción de la línea {{ $i + 1 }}"></td>
                            <td class="numero"><input type="text" name="cantidad[{{ $i }}]" class="campo-numero" inputmode="decimal"
                                       value="{{ $linea['cantidad'] }}" aria-label="Cantidad de la línea {{ $i + 1 }}"></td>
                            <td class="numero"><input type="text" name="precio[{{ $i }}]" class="campo-numero" inputmode="decimal"
                                       value="{{ $linea['precio_unitario'] }}" aria-label="Precio de la línea {{ $i + 1 }}"></td>
                            <td class="numero"><input type="text" name="descuento[{{ $i }}]" class="campo-numero campo-corto" inputmode="decimal"
                                       value="{{ $linea['descuento'] }}" aria-label="Descuento de la línea {{ $i + 1 }}"></td>
                            <td class="numero"><b>{{ euros(\App\Documentos\Calculo::importe($linea)) }}</b></td>
                        @endif
                        {{-- Botones de la línea: su "accion" lleva la posición (subir-0, quitar-2...) --}}
                        <td class="botones-linea">
                            <button type="submit" name="accion" value="subir-{{ $i }}" title="Subir" aria-label="Subir línea {{ $i + 1 }}" @disabled($i == 0)><x-icono nombre="arriba" :tam="16" /></button>
                            <button type="submit" name="accion" value="bajar-{{ $i }}" title="Bajar" aria-label="Bajar línea {{ $i + 1 }}" @disabled($i == count($lineas) - 1)><x-icono nombre="abajo" :tam="16" /></button>
                            <button type="submit" name="accion" value="quitar-{{ $i }}" title="Quitar" aria-label="Quitar línea {{ $i + 1 }}" class="quitar"><x-icono nombre="cerrar" :tam="16" /></button>
                        </td>
                    </tr>
                @endforeach
            </table>
        @endif

        <div class="panel-cuerpo">
            @if (count($lineas) > 0)
                <div class="zona-totales">
                    @include('documentos.totales')
                </div>
                <p class="nota-recalcular">
                    Si cambias cantidades, precios o descuentos, pulsa
                    <button type="submit" name="accion" value="actualizar" class="boton-secundario"><x-icono nombre="recalcular" :tam="15" /> Recalcular</button>
                    para ver los importes nuevos (también se recalculan al guardar).
                </p>
            @endif

            <!-- AÑADIR LÍNEAS -->
            <div class="anadir-lineas">
                <div class="fila-anadir">
                    <span class="etiqueta-fila"><x-icono nombre="paquete" :tam="17" /> Producto</span>
                    <div class="campo-busqueda campo-flexible">
                        <x-icono nombre="buscar" />
                        <input type="text" name="producto" list="lista-productos" autocomplete="off" aria-label="Producto"
                               placeholder="Escribe código o descripción y elige de la lista" value="{{ old('producto') }}">
                    </div>
                    <input type="text" name="cantidad_producto" class="campo-numero campo-corto" inputmode="numeric" title="Cantidad" aria-label="Cantidad"
                           value="{{ old('cantidad_producto', '1') }}">
                    <button type="submit" name="accion" value="anadir_producto" class="boton boton-claro boton-alto"><x-icono nombre="mas" :tam="16" /> Añadir producto</button>
                </div>
                {{-- Las líneas libres (mano de obra, portes...) solo en ventas: lo que se compra va al almacén --}}
                @if (!$esCompra)
                <div class="fila-anadir">
                    <span class="etiqueta-fila"><x-icono nombre="herramienta" :tam="17" /> Línea libre</span>
                    <input type="text" name="libre_descripcion" maxlength="255" class="campo-flexible" aria-label="Concepto de la línea libre"
                           placeholder="Concepto: mano de obra, desplazamiento..." value="{{ old('libre_descripcion') }}">
                    <input type="text" name="libre_cantidad" class="campo-numero campo-corto" inputmode="decimal" placeholder="Cant." aria-label="Cantidad"
                           value="{{ old('libre_cantidad') }}">
                    <input type="text" name="libre_precio" class="campo-numero campo-corto" inputmode="decimal" placeholder="Precio" aria-label="Precio"
                           value="{{ old('libre_precio') }}">
                    <button type="submit" name="accion" value="anadir_libre" class="boton boton-claro boton-alto"><x-icono nombre="mas" :tam="16" /> Añadir línea libre</button>
                </div>
                @endif
                <div class="fila-anadir">
                    <span class="etiqueta-fila"><x-icono nombre="nota" :tam="17" /> Observación</span>
                    <input type="text" name="observacion" maxlength="255" class="campo-flexible" aria-label="Texto de la observación"
                           placeholder="Ej: Cuadro eléctrico de la planta baja:" value="{{ old('observacion') }}">
                    <button type="submit" name="accion" value="anadir_observacion" class="boton boton-claro boton-alto"><x-icono nombre="mas" :tam="16" /> Añadir observación</button>
                </div>
                <small>Las líneas nuevas se añaden al final; con las flechas de cada línea las colocas donde quieras.</small>
            </div>
        </div>
    </section>

    {{-- GUARDAR: barra que se queda pegada abajo mientras bajas por el editor --}}
    <div class="barra-guardar">
        @if ($editando)
            <button type="submit" name="accion" value="descartar" class="boton-secundario enlace-peligro">Cancelar cambios</button>
            <button type="submit" name="accion" value="guardar" class="boton boton-grande"><x-icono nombre="guardar" :tam="18" /> Guardar cambios</button>
        @else
            <button type="submit" name="accion" value="descartar" class="boton-secundario enlace-peligro">Descartar este {{ $documento }}</button>
            <button type="submit" name="accion" value="guardar" class="boton boton-grande"><x-icono nombre="guardar" :tam="18" /> Guardar {{ $documento }}</button>
        @endif
    </div>
</form>

{{-- SUGERENCIAS PARA LOS BUSCADORES (el navegador las enseña al escribir) --}}
@if ($esCompra)
    <datalist id="lista-proveedores">
        @foreach ($proveedores as $prov)
            <option value="{{ $prov->textoSugerencia() }}"></option>
        @endforeach
    </datalist>
    {{-- En los pedidos a proveedor se enseña el precio de compra y el mínimo (para saber cuánto pedir) --}}
    <datalist id="lista-productos">
        @foreach ($productos as $pro)
            <option value="{{ $pro->codigo }} | {{ $pro->nombre }} (compra {{ euros($pro->precio_compra) }}, stock: {{ $pro->stock }}, mínimo: {{ $pro->stock_minimo }})"></option>
        @endforeach
    </datalist>
@else
    <datalist id="lista-clientes">
        @foreach ($clientes as $cli)
            <option value="{{ $cli->textoSugerencia() }}"></option>
        @endforeach
    </datalist>
    <datalist id="lista-productos">
        @foreach ($productos as $pro)
            <option value="{{ $pro->codigo }} | {{ $pro->nombre }} ({{ euros($pro->precio_venta) }}, stock: {{ $pro->stock }})"></option>
        @endforeach
    </datalist>
@endif
@endsection

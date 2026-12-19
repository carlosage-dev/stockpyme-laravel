{{-- FORMULARIO DE PRODUCTO: sirve para crear y para editar.
     Si el producto ya existe en la BD ($producto->exists) estamos editando. --}}
@extends('layouts.app')

@php
    $modoEdicion = $producto->exists;
    // old('campo', valor): lo que escribió antes de fallar la validación, o el valor que tiene
    $categoriaElegida = old('id_categoria', $producto->id_categoria);
    $proveedorElegido = old('id_proveedor', $producto->id_proveedor);
@endphp

@section('titulo', $modoEdicion ? 'Editar producto ' . $producto->codigo : 'Nuevo producto')

@section('contenido')
<div class="titulo-pagina">
    <div>
        <p class="miga">Inventario &nbsp;/&nbsp; <a href="{{ route('productos.index') }}">Productos</a> &nbsp;/&nbsp; {{ $modoEdicion ? 'Editar' : 'Nuevo' }}</p>
        <h1>{{ $modoEdicion ? 'Editar producto ' . $producto->codigo : 'Nuevo producto' }}</h1>
        <p class="subtitulo">
            {{ $modoEdicion ? 'Cambia los datos del producto. El stock se cambia desde Movimientos.' : 'Da de alta un producto nuevo en el catálogo.' }}
        </p>
    </div>
    <div class="botones-titulo">
        <a href="{{ route('productos.index') }}" class="boton boton-claro"><x-icono nombre="volver" :tam="16" /> Volver a productos</a>
    </div>
</div>

@include('partes.mensajes', ['estrecho' => true])

{{-- enctype="multipart/form-data": hace falta para poder enviar un archivo (la foto) --}}
<form method="POST" enctype="multipart/form-data" class="panel panel-estrecho"
      action="{{ $modoEdicion ? route('productos.update', $producto) : route('productos.store') }}">
    @csrf
    @if ($modoEdicion)
        @method('PUT')
    @endif

    <div class="panel-cabecera">
        <h2><x-icono nombre="paquete" :tam="19" /> Datos del producto</h2>
        <div class="panel-cabecera-extra">
            <span class="nota-obligatorios">Los campos con <b class="obligatorio">*</b> son obligatorios</span>
        </div>
    </div>

    <div class="panel-cuerpo rejilla-campos">
        <div class="campo">
            <label for="codigo">Código <span class="obligatorio">*</span></label>
            <input type="text" name="codigo" id="codigo" maxlength="30" value="{{ old('codigo', $producto->codigo) }}">
        </div>
        <div class="campo">
            <label for="id_categoria">Categoría</label>
            <select name="id_categoria" id="id_categoria">
                <option value="">-- Sin categoría --</option>
                @foreach ($categorias as $cat)
                    <option value="{{ $cat->id_categoria }}" @selected($cat->id_categoria == $categoriaElegida)>{{ $cat->nombre }}</option>
                @endforeach
            </select>
        </div>
        <div class="campo campo-completo">
            <label for="nombre">Nombre <span class="obligatorio">*</span></label>
            <input type="text" name="nombre" id="nombre" maxlength="150" value="{{ old('nombre', $producto->nombre) }}">
        </div>
        <div class="campo campo-completo">
            <label for="id_proveedor">Proveedor habitual</label>
            <select name="id_proveedor" id="id_proveedor">
                <option value="">-- Sin proveedor --</option>
                @foreach ($proveedores as $prov)
                    <option value="{{ $prov->id_proveedor }}" @selected($prov->id_proveedor == $proveedorElegido)>{{ $prov->nombre }}</option>
                @endforeach
            </select>
            <small>A quién se lo compras normalmente. Se usará para preparar el pedido cuando baje del mínimo.</small>
        </div>
        <div class="campo">
            <label for="precio_compra">Precio de compra (€) <span class="obligatorio">*</span></label>
            <input type="text" name="precio_compra" id="precio_compra" inputmode="decimal" value="{{ old('precio_compra', $producto->precio_compra) }}">
        </div>
        <div class="campo">
            <label for="precio_venta">Precio de venta (€) <span class="obligatorio">*</span></label>
            <input type="text" name="precio_venta" id="precio_venta" inputmode="decimal" value="{{ old('precio_venta', $producto->precio_venta) }}">
        </div>
        <div class="campo">
            <label for="stock">Stock actual <span class="obligatorio">*</span></label>
            @if ($modoEdicion)
                {{-- disabled: se ve pero no se envía --}}
                <input type="text" id="stock" value="{{ $producto->stock }}" disabled>
                <small>El stock solo se cambia desde <a href="{{ route('movimientos.index') }}">Movimientos</a>, para que quede registrado.</small>
            @else
                <input type="text" name="stock" id="stock" inputmode="numeric" value="{{ old('stock', $producto->stock) }}">
                <small>Si es más de 0, entra como un movimiento "Stock inicial".</small>
            @endif
        </div>
        <div class="campo">
            <label for="stock_minimo">Stock mínimo <span class="obligatorio">*</span></label>
            <input type="text" name="stock_minimo" id="stock_minimo" inputmode="numeric" value="{{ old('stock_minimo', $producto->stock_minimo) }}">
            <small>Si el stock baja de aquí, el producto sale marcado como "Bajo mínimo".</small>
        </div>

        {{-- FOTO (opcional): se ve en el listado con el botón de la cámara --}}
        <div class="campo campo-completo">
            <label for="foto">Foto del producto</label>
            <div class="campo-foto">
                @if ($producto->foto)
                    <img src="{{ route('productos.foto', [$producto, 'v' => basename($producto->foto)]) }}" alt="Foto actual de {{ $producto->codigo }}" class="miniatura-foto">
                @else
                    <span class="miniatura-foto miniatura-vacia"><x-icono nombre="imagen" :tam="26" /></span>
                @endif
                <div class="campo-foto-datos">
                    <input type="file" name="foto" id="foto" accept="image/jpeg,image/png,image/webp">
                    <small>
                        JPG, PNG o WEBP de hasta 5 MB.
                        @if ($producto->foto) Si eliges otra, sustituye a la actual. @endif
                        @if ($errors->any()) <b>Si había elegido una foto, vuelve a elegirla</b> (el navegador no la guarda al fallar). @endif
                    </small>
                    @if ($producto->foto)
                        <label class="casilla"><input type="checkbox" name="quitar_foto" value="1" @checked(old('quitar_foto'))> Quitar la foto</label>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="panel-pie">
        <div class="botones">
            <a href="{{ route('productos.index') }}" class="boton boton-claro">Cancelar</a>
            <button type="submit" class="boton"><x-icono nombre="guardar" :tam="17" /> Guardar</button>
        </div>
    </div>
</form>
@endsection

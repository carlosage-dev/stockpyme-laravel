@extends('layouts.app')

{{-- El mismo formulario sirve para crear y para editar: $proveedor->exists dice si ya está en la BD --}}
@php
    $editando = $proveedor->exists;
    $urlCancelar = $editando ? route('proveedores.show', $proveedor) : route('proveedores.index');
@endphp

@section('titulo', $editando ? 'Editar ' . $proveedor->nombre : 'Nuevo proveedor')

@section('contenido')
<div class="titulo-pagina">
    <div>
        <p class="miga">Compras &nbsp;/&nbsp; <a href="{{ route('proveedores.index') }}">Proveedores</a> &nbsp;/&nbsp; {{ $editando ? 'Editar' : 'Nuevo' }}</p>
        <h1>{{ $editando ? 'Editar ' . $proveedor->nombre : 'Nuevo proveedor' }}</h1>
        <p class="subtitulo">{{ $editando ? 'Cambia los datos del proveedor.' : 'Da de alta un proveedor para hacerle pedidos y asignárselo a tus productos.' }}</p>
    </div>
    <div class="botones-titulo">
        <a href="{{ $urlCancelar }}" class="boton boton-claro"><x-icono nombre="volver" :tam="16" /> Volver</a>
    </div>
</div>

@include('partes.mensajes', ['estrecho' => true])

<form method="POST" action="{{ $editando ? route('proveedores.update', $proveedor) : route('proveedores.store') }}" class="panel panel-estrecho">
    @csrf
    @if ($editando)
        @method('PUT')
    @endif

    <div class="panel-cabecera">
        <h2><x-icono nombre="camion" :tam="19" /> Datos del proveedor</h2>
        <div class="panel-cabecera-extra">
            <span class="nota-obligatorios">Los campos con <b class="obligatorio">*</b> son obligatorios</span>
        </div>
    </div>

    {{-- old('campo', valor): lo que se escribió si hubo un error; si no, el valor que tiene el proveedor --}}
    <div class="panel-cuerpo rejilla-campos">
        <div class="campo campo-completo">
            <label for="nombre">Nombre o razón social <span class="obligatorio">*</span></label>
            <input type="text" name="nombre" id="nombre" maxlength="150" value="{{ old('nombre', $proveedor->nombre) }}">
        </div>

        <div class="campo">
            <label for="cif">CIF / NIF <span class="obligatorio">*</span></label>
            <input type="text" name="cif" id="cif" maxlength="15" placeholder="Ej: B12345678" value="{{ old('cif', $proveedor->cif) }}">
        </div>

        <div class="campo">
            <label for="contacto">Persona de contacto</label>
            <input type="text" name="contacto" id="contacto" maxlength="100" placeholder="Ej: Marta Ruiz (comercial)"
                   value="{{ old('contacto', $proveedor->contacto) }}">
        </div>

        <div class="campo">
            <label for="telefono">Teléfono</label>
            <input type="text" name="telefono" id="telefono" maxlength="20" value="{{ old('telefono', $proveedor->telefono) }}">
        </div>

        <div class="campo">
            <label for="email">Email para pedidos</label>
            <input type="text" name="email" id="email" maxlength="150" value="{{ old('email', $proveedor->email) }}">
        </div>

        <div class="campo campo-completo">
            <label for="direccion">Dirección</label>
            <input type="text" name="direccion" id="direccion" maxlength="255" placeholder="Calle, número, código postal y población"
                   value="{{ old('direccion', $proveedor->direccion) }}">
        </div>
    </div>

    <div class="panel-pie">
        <span></span>
        <div class="botones">
            <a href="{{ $urlCancelar }}" class="boton boton-claro">Cancelar</a>
            <button type="submit" class="boton"><x-icono nombre="guardar" :tam="17" /> Guardar</button>
        </div>
    </div>
</form>
@endsection

@extends('layouts.app')

{{-- El mismo formulario sirve para crear y para editar: $cliente->exists dice si ya está en la BD --}}
@php
    $editando = $cliente->exists;
    $urlCancelar = $editando ? route('clientes.show', $cliente) : route('clientes.index');
@endphp

@section('titulo', $editando ? 'Editar ' . $cliente->nombre : 'Nuevo cliente')

@section('contenido')
<div class="titulo-pagina">
    <div>
        <p class="miga">Ventas &nbsp;/&nbsp; <a href="{{ route('clientes.index') }}">Clientes</a> &nbsp;/&nbsp; {{ $editando ? 'Editar' : 'Nuevo' }}</p>
        <h1>{{ $editando ? 'Editar ' . $cliente->nombre : 'Nuevo cliente' }}</h1>
        <p class="subtitulo">{{ $editando ? 'Cambia los datos del cliente.' : 'Da de alta un cliente para usarlo en presupuestos y pedidos.' }}</p>
    </div>
    <div class="botones-titulo">
        <a href="{{ $urlCancelar }}" class="boton boton-claro"><x-icono nombre="volver" :tam="16" /> Volver</a>
    </div>
</div>

@include('partes.mensajes', ['estrecho' => true])

<form method="POST" action="{{ $editando ? route('clientes.update', $cliente) : route('clientes.store') }}" class="panel panel-estrecho">
    @csrf
    @if ($editando)
        @method('PUT')
    @endif

    <div class="panel-cabecera">
        <h2><x-icono nombre="persona" :tam="19" /> Datos del cliente</h2>
        <div class="panel-cabecera-extra">
            <span class="nota-obligatorios">Los campos con <b class="obligatorio">*</b> son obligatorios</span>
        </div>
    </div>

    {{-- old('campo', valor): lo que se escribió si hubo un error; si no, el valor que tiene el cliente --}}
    <div class="panel-cuerpo rejilla-campos">
        <div class="campo campo-completo">
            <span class="etiqueta-campo">Tipo de cliente <span class="obligatorio">*</span></span>
            <div class="opciones-radio">
                <label><input type="radio" name="tipo" value="empresa" @checked(old('tipo', $cliente->tipo) == 'empresa')> <x-icono nombre="empresa" :tam="16" /> Empresa</label>
                <label><input type="radio" name="tipo" value="particular" @checked(old('tipo', $cliente->tipo) == 'particular')> <x-icono nombre="persona" :tam="16" /> Particular</label>
            </div>
        </div>

        <div class="campo campo-completo">
            <label for="nombre">Nombre o razón social <span class="obligatorio">*</span></label>
            <input type="text" name="nombre" id="nombre" maxlength="150" value="{{ old('nombre', $cliente->nombre) }}">
        </div>

        <div class="campo">
            <label for="nif">NIF / CIF</label>
            <input type="text" name="nif" id="nif" maxlength="15" placeholder="Ej: B12345678 o 12345678Z" value="{{ old('nif', $cliente->nif) }}">
            <small>Obligatorio para empresas. Para particulares es opcional.</small>
        </div>

        <div class="campo">
            <label for="telefono">Teléfono</label>
            <input type="text" name="telefono" id="telefono" maxlength="20" value="{{ old('telefono', $cliente->telefono) }}">
        </div>

        <div class="campo">
            <label for="email">Email</label>
            <input type="text" name="email" id="email" maxlength="150" value="{{ old('email', $cliente->email) }}">
        </div>

        <div class="campo">
            <label for="direccion">Dirección</label>
            <input type="text" name="direccion" id="direccion" maxlength="255" placeholder="Calle, número, código postal y población"
                   value="{{ old('direccion', $cliente->direccion) }}">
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

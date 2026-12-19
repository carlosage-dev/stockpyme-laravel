{{-- Formulario de usuario: lo usan "Nuevo usuario" (create) y "Editar" (edit) --}}
@extends('layouts.app')

@php
    $modoEdicion = $usuario->exists;                          // exists = ya está guardado en la BD
    $esUnoMismo = $modoEdicion && $usuario->is(auth()->user());
    $rol = old('rol', $usuario->rol);                         // lo que eligió antes de fallar, o el que tiene
@endphp

@section('titulo', $modoEdicion ? 'Editar usuario' : 'Nuevo usuario')

@section('contenido')
<div class="titulo-pagina">
    <div>
        <p class="miga">Datos &nbsp;/&nbsp; <a href="{{ route('usuarios.index') }}">Usuarios</a> &nbsp;/&nbsp; {{ $modoEdicion ? 'Editar' : 'Nuevo' }}</p>
        <h1>{{ $modoEdicion ? 'Editar a ' . $usuario->nombre : 'Nuevo usuario' }}</h1>
        <p class="subtitulo">
            {{ $modoEdicion ? 'Cambia sus datos, su rol o su contraseña.' : 'Crea el acceso de un empleado o de otro administrador.' }}
        </p>
    </div>
    <div class="botones-titulo">
        <a href="{{ route('usuarios.index') }}" class="boton boton-claro"><x-icono nombre="volver" :tam="16" /> Volver a usuarios</a>
    </div>
</div>

@include('partes.mensajes', ['estrecho' => true])

{{-- Al crear va a usuarios.store (POST); al editar a usuarios.update, que espera PUT:
     los formularios HTML solo saben GET y POST, así que @method('PUT') añade un campo oculto que se lo indica a Laravel --}}
<form method="POST" action="{{ $modoEdicion ? route('usuarios.update', $usuario) : route('usuarios.store') }}"
      class="panel panel-estrecho" autocomplete="off">
    @csrf
    @if ($modoEdicion)
        @method('PUT')
    @endif

    <div class="panel-cabecera">
        <h2><x-icono nombre="persona" :tam="19" /> Datos del usuario</h2>
        <div class="panel-cabecera-extra">
            <span class="nota-obligatorios">Los campos con <b class="obligatorio">*</b> son obligatorios</span>
        </div>
    </div>

    <div class="panel-cuerpo rejilla-campos">
        <div class="campo">
            <label for="nombre">Nombre <span class="obligatorio">*</span></label>
            <input type="text" name="nombre" id="nombre" maxlength="100" value="{{ old('nombre', $usuario->nombre) }}">
        </div>

        <div class="campo">
            <label for="email">Email <span class="obligatorio">*</span></label>
            <input type="email" name="email" id="email" maxlength="150" value="{{ old('email', $usuario->email) }}">
            <small>Es con lo que inicia sesión.</small>
        </div>

        <div class="campo campo-completo">
            <span class="etiqueta-campo">Rol <span class="obligatorio">*</span></span>
            @if ($esUnoMismo)
                <p class="texto-gris"><x-icono nombre="candado" :tam="15" /> Eres tú: no puedes cambiarte el rol a ti mismo.</p>
            @else
                <div class="opciones-radio">
                    <label><input type="radio" name="rol" value="empleado" @checked($rol == 'empleado')> <x-icono nombre="persona" :tam="16" /> Empleado</label>
                    <label><input type="radio" name="rol" value="admin" @checked($rol == 'admin')> <x-icono nombre="escudo" :tam="16" /> Administrador</label>
                </div>
                <small>El empleado no ve el precio de compra, no crea ni cambia productos, no importa Excel y no entra en Compras ni en Usuarios.</small>
            @endif
        </div>

        <div class="campo">
            <label for="password">{{ $modoEdicion ? 'Nueva contraseña' : 'Contraseña' }} @unless ($modoEdicion)<span class="obligatorio">*</span>@endunless</label>
            <input type="password" name="password" id="password" autocomplete="new-password">
            <small>{{ $modoEdicion ? 'Déjala en blanco para no cambiarla.' : 'Mínimo 8 caracteres.' }}</small>
        </div>

        <div class="campo">
            {{-- Se llama password_confirmation para que funcione la regla "confirmed" --}}
            <label for="password_confirmation">Repite la contraseña @unless ($modoEdicion)<span class="obligatorio">*</span>@endunless</label>
            <input type="password" name="password_confirmation" id="password_confirmation" autocomplete="new-password">
        </div>
    </div>

    <div class="panel-pie">
        <div class="botones">
            <a href="{{ route('usuarios.index') }}" class="boton boton-claro">Cancelar</a>
            <button type="submit" class="boton"><x-icono nombre="guardar" :tam="17" /> Guardar</button>
        </div>
    </div>
</form>
@endsection

@extends('layouts.app')

@section('titulo', 'Borrar usuario')

@section('contenido')
<div class="titulo-pagina">
    <div>
        <p class="miga">Datos &nbsp;/&nbsp; <a href="{{ route('usuarios.index') }}">Usuarios</a> &nbsp;/&nbsp; Borrar</p>
        <h1>Borrar a {{ $usuario->nombre }}</h1>
    </div>
</div>

<!-- CONFIRMAR BORRADO: esta página solo pregunta; se borra al enviar el formulario (DELETE) -->
<form method="POST" action="{{ route('usuarios.destroy', $usuario) }}" class="panel panel-estrecho panel-peligro">
    @csrf
    @method('DELETE')

    <div class="panel-cabecera">
        <h2><x-icono nombre="borrar" :tam="19" /> ¿Seguro que quieres borrarlo?</h2>
    </div>

    <div class="panel-cuerpo texto-confirmar">
        <p>Vas a borrar a <strong>{{ $usuario->nombre }}</strong> ({{ $usuario->email }}). Ya no podrá iniciar sesión.</p>
        <p>Lo que haya hecho (movimientos, presupuestos, pedidos, facturas) no se borra: se queda sin usuario.</p>
    </div>

    <div class="panel-pie">
        <span><x-icono nombre="alerta" :tam="16" /> Esta acción no se puede deshacer.</span>
        <div class="botones">
            <a href="{{ route('usuarios.index') }}" class="boton boton-claro">Cancelar</a>
            <button type="submit" class="boton boton-peligro"><x-icono nombre="borrar" :tam="16" /> Sí, borrar</button>
        </div>
    </div>
</form>
@endsection

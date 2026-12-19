@extends('layouts.app')

@section('titulo', 'Borrar producto ' . $producto->codigo)

@section('contenido')
<div class="titulo-pagina">
    <div>
        <p class="miga">Inventario &nbsp;/&nbsp; <a href="{{ route('productos.index') }}">Productos</a> &nbsp;/&nbsp; Borrar</p>
        <h1>Borrar producto {{ $producto->codigo }}</h1>
    </div>
</div>

@if ($motivo)
    {{-- No se puede borrar: se explica por qué y no se enseña el botón --}}
    <section class="panel panel-estrecho">
        <div class="panel-cabecera">
            <h2><x-icono nombre="prohibido" :tam="19" /> No se puede borrar</h2>
        </div>
        <div class="panel-cuerpo texto-confirmar">
            <p><strong>{{ $producto->codigo }} · {{ $producto->nombre }}</strong></p>
            <p>{{ $motivo }}</p>
        </div>
        <div class="panel-pie">
            <span></span>
            <div class="botones">
                <a href="{{ route('productos.index') }}" class="boton boton-claro"><x-icono nombre="volver" :tam="16" /> Volver a productos</a>
            </div>
        </div>
    </section>
@else
    {{-- CONFIRMAR BORRADO: esta página solo pregunta; se borra al enviar el formulario (DELETE) --}}
    <form method="POST" action="{{ route('productos.destroy', $producto) }}" class="panel panel-estrecho panel-peligro">
        @csrf
        @method('DELETE')

        <div class="panel-cabecera">
            <h2><x-icono nombre="borrar" :tam="19" /> ¿Seguro que quieres borrarlo?</h2>
        </div>

        <div class="panel-cuerpo texto-confirmar">
            <p>Vas a borrar <strong>{{ $producto->codigo }} · {{ $producto->nombre }}</strong> del catálogo{{ $producto->foto ? ', con su foto' : '' }}.</p>
        </div>

        <div class="panel-pie">
            <span><x-icono nombre="alerta" :tam="16" /> Esta acción no se puede deshacer.</span>
            <div class="botones">
                <a href="{{ route('productos.index') }}" class="boton boton-claro">Cancelar</a>
                <button type="submit" class="boton boton-peligro"><x-icono nombre="borrar" :tam="16" /> Sí, borrar</button>
            </div>
        </div>
    </form>
@endif
@endsection

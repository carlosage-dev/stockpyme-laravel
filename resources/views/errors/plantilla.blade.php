{{-- Plantilla común de las páginas de error (403, 404, 419, 429, 500). Recibe $titulo y $mensaje --}}
@extends('layouts.app')

@section('titulo', $titulo)

@section('contenido')
@auth
    <div class="titulo-pagina">
        <div>
            <h1>{{ $titulo }}</h1>
            <p class="subtitulo">No se ha podido hacer lo que pedías.</p>
        </div>
    </div>
@endauth

<section class="panel panel-estrecho panel-peligro">
    <div class="panel-cabecera">
        <h2><x-icono nombre="alerta" :tam="19" /> {{ $titulo }}</h2>
    </div>
    <div class="panel-cuerpo texto-confirmar">
        <p>{{ $mensaje }}</p>
    </div>
    <div class="panel-pie">
        <div class="botones">
            <a href="{{ route('inicio') }}" class="boton boton-claro"><x-icono nombre="volver" :tam="16" /> Ir al inicio</a>
        </div>
    </div>
</section>
@endsection

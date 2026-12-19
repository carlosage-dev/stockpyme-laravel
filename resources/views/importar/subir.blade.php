@extends('layouts.app')

@section('titulo', 'Importar Excel')

@section('contenido')
<div class="titulo-pagina">
    <div>
        <p class="miga">Datos &nbsp;/&nbsp; Importar Excel &nbsp;/&nbsp; Paso 1 de 4</p>
        <h1>Importar productos desde Excel</h1>
        <p class="subtitulo">Sube un archivo y en los siguientes pasos verás una vista previa y elegirás qué columna es cada dato.</p>
    </div>
</div>

{{-- Si acabamos de importar, los 4 pasos salen como hechos --}}
@include('partes.pasos-importar', ['pasoActual' => session('ok') ? 5 : 1])

@if (session('ok'))
    <div class="ok">
        <x-icono nombre="check" /> {{ session('ok') }}
        <a href="{{ route('productos.index') }}" class="boton boton-claro boton-pequeno a-la-derecha">Ver productos</a>
    </div>
@endif
@include('partes.mensajes', ['sinOk' => true])

{{-- enctype="multipart/form-data": hace falta para enviar un archivo --}}
<form method="POST" action="{{ route('importar.subir') }}" enctype="multipart/form-data" class="panel panel-estrecho">
    @csrf
    <div class="panel-cabecera">
        <h2><x-icono nombre="excel" :tam="19" /> Subir archivo</h2>
    </div>
    <div class="panel-cuerpo">
        <div class="zona-archivo">
            <span class="icono-grande"><x-icono nombre="subir" :tam="24" /></span>
            <label for="archivo" class="etiqueta-campo">Elige el archivo con tus productos</label>
            <input type="file" name="archivo" id="archivo" accept=".xlsx,.xls,.csv">
            <p><small>Formatos <b>.xlsx, .xls o .csv</b> · máximo 2 MB</small></p>
        </div>
    </div>
    <div class="panel-pie">
        <span>No se guarda nada hasta el último paso.</span>
        <div class="botones">
            <button type="submit" class="boton">Subir y ver vista previa <x-icono nombre="siguiente" :tam="16" /></button>
        </div>
    </div>
</form>
@endsection

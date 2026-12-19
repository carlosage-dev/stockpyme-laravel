@extends('layouts.app')

@section('titulo', 'Importar Excel')

@section('contenido')
<div class="titulo-pagina">
    <div>
        <p class="miga">Datos &nbsp;/&nbsp; Importar Excel &nbsp;/&nbsp; Paso 2 de 4</p>
        <h1>Asignar columnas</h1>
        <p class="subtitulo">
            <b>{{ $nombreArchivo }}</b> · cabecera detectada en la fila {{ $filaCabecera + 1 }} · {{ $totalFilasDatos }} filas de datos
        </p>
    </div>
</div>

@include('partes.pasos-importar', ['pasoActual' => 2])
@include('partes.mensajes')

<form method="POST" action="{{ route('importar.columnas') }}" class="panel">
    @csrf
    <input type="hidden" name="hoja" value="{{ $indiceHoja }}">

    <div class="panel-cabecera">
        <h2><x-icono nombre="excel" :tam="19" /> Vista previa</h2>
        <span class="contador-panel">10 primeras filas</span>
    </div>

    {{-- Elegir la hoja (solo si el Excel tiene más de una) --}}
    @if (count($hojas) > 1)
        <div class="panel-barra hojas">
            <span class="etiqueta-campo">Hoja:</span>
            @foreach ($hojas as $i => $nombreHoja)
                @if ($i == $indiceHoja)
                    <span class="hoja-activa">{{ $nombreHoja }}</span>
                @else
                    <a href="{{ route('importar', ['hoja' => $i]) }}">{{ $nombreHoja }}</a>
                @endif
            @endforeach
        </div>
    @endif

    <div class="panel-barra">
        <small><x-icono nombre="info" :tam="16" /> Revisa los desplegables: dicen qué dato hay en cada columna. Elige "No importar" en las que no sirvan.</small>
    </div>

    <div class="tabla-previa">
        <table>
            {{-- Fila 1: un desplegable por columna --}}
            <tr>
                @foreach ($cabecera as $indice => $tituloColumna)
                    <th>
                        <select name="columnas[{{ $indice }}]" aria-label="Qué dato hay en la columna {{ $indice + 1 }}">
                            <option value="">-- No importar --</option>
                            @foreach (\App\Excel\Importador::CAMPOS as $campo => $texto)
                                <option value="{{ $campo }}" @selected(($campoDeColumna[$indice] ?? '') == $campo)>{{ $texto }}</option>
                            @endforeach
                        </select>
                    </th>
                @endforeach
            </tr>
            {{-- Fila 2: los títulos originales del Excel --}}
            <tr class="titulos-excel">
                @foreach ($cabecera as $tituloColumna)
                    <td>{{ $tituloColumna }}</td>
                @endforeach
            </tr>
            {{-- Las filas de datos, tal cual vienen --}}
            @foreach ($filasPrevia as $fila)
                <tr>
                    @foreach ($cabecera as $indice => $tituloColumna)
                        <td>{{ $fila[$indice] ?? '' }}</td>
                    @endforeach
                </tr>
            @endforeach
        </table>
    </div>

    <div class="panel-pie">
        {{-- "Cancelar" va en otro formulario (no se puede meter un formulario dentro de otro):
             el atributo form="form-cancelar" hace que este botón envíe el formulario de abajo --}}
        <button type="submit" form="form-cancelar" class="boton boton-claro">Cancelar y subir otro archivo</button>
        <div class="botones">
            <button type="submit" class="boton">Revisar datos <x-icono nombre="siguiente" :tam="16" /></button>
        </div>
    </div>
</form>

<form method="POST" action="{{ route('importar.cancelar') }}" id="form-cancelar" hidden>
    @csrf
</form>
@endsection

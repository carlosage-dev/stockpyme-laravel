@extends('layouts.app')

@section('titulo', 'Revisar importación')

{{-- @use: para escribir Importador::CAMPOS en vez de \App\Excel\Importador::CAMPOS --}}
@use('App\Excel\Importador')

@section('contenido')
<div class="titulo-pagina">
    <div>
        <p class="miga">Datos &nbsp;/&nbsp; Importar Excel &nbsp;/&nbsp; Paso 3 de 4</p>
        <h1>Revisar importación</h1>
        <p class="subtitulo"><b>{{ $nombreArchivo }}</b> · así quedarán los datos después de limpiarlos</p>
    </div>
</div>

@include('partes.pasos-importar', ['pasoActual' => 3])
@include('partes.mensajes')

{{-- RESUMEN --}}
<div class="resumen">
    <div class="tarjeta tarjeta-ok">
        <div class="tarjeta-cabecera"><x-icono nombre="check" :tam="17" /> Listas para guardar</div>
        <div class="tarjeta-cuerpo resumen-cuerpo">
            <strong>{{ count($correctos) }}</strong> filas
            <span class="resumen-etiquetas">
                <span class="etiqueta-nuevo">{{ $numNuevos }} nuevas</span>
                <span class="etiqueta-actualizar">{{ count($correctos) - $numNuevos - $numSinCambios }} a actualizar</span>
                <span class="etiqueta-igual">{{ $numSinCambios }} sin cambios</span>
            </span>
        </div>
    </div>
    <div class="tarjeta tarjeta-mal">
        <div class="tarjeta-cabecera"><x-icono nombre="alerta" :tam="17" /> Con errores o en edición</div>
        <div class="tarjeta-cuerpo resumen-cuerpo">
            <strong>{{ count($conErrores) }}</strong> filas · corrígelas en la tabla de abajo o se quedarán fuera
        </div>
    </div>
</div>

{{-- FILAS CON ERRORES: se pueden corregir aquí mismo --}}
@if (count($conErrores) > 0)
    <form method="POST" action="{{ route('importar.revalidar') }}" class="panel">
        @csrf
        <div class="panel-cabecera">
            <h2><span class="texto-rojo"><x-icono nombre="alerta" :tam="19" /></span> Filas con errores o en edición</h2>
            <span class="contador-panel">{{ count($conErrores) }}</span>
            <div class="panel-cabecera-extra">
                <small>Corrige los valores y pulsa "Revalidar". Las que sigan con errores no se importarán.</small>
            </div>
        </div>
        <div class="tabla-previa">
            <table>
                <tr>
                    <th>Fila</th>
                    @foreach ($mapa as $campo => $indice)
                        <th>{{ Importador::CAMPOS[$campo] }}</th>
                    @endforeach
                    <th>Errores</th>
                </tr>
                @foreach ($conErrores as $n => $reg)
                    <tr class="{{ count($reg['errores']) > 0 ? 'bajo-minimo' : 'fila-aviso' }}">
                        <td class="texto-fuerte">{{ $reg['fila'] }}</td>
                        @foreach ($mapa as $campo => $indice)
                            <td>
                                <input type="text" class="celda-editable" name="filas[{{ $n }}][{{ $campo }}]"
                                       value="{{ $reg['raw'][$campo] }}" aria-label="{{ Importador::CAMPOS[$campo] }} de la fila {{ $reg['fila'] }}">
                            </td>
                        @endforeach
                        <td>
                            @if (count($reg['errores']) == 0)
                                <small>Sin errores. Cambia lo que quieras y pulsa "Revalidar".</small>
                            @endif
                            <ul class="lista-errores">
                                @foreach ($reg['errores'] as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </td>
                    </tr>
                @endforeach
            </table>
        </div>
        <div class="panel-pie">
            <div class="botones">
                <button type="submit" class="boton boton-suave"><x-icono nombre="recalcular" :tam="16" /> Revalidar</button>
            </div>
        </div>
    </form>
@endif

{{-- FILAS CORRECTAS: así quedarán los datos después de limpiarlos --}}
@if (count($correctos) > 0)
    <section class="panel">
        <div class="panel-cabecera">
            <h2><span class="texto-verde"><x-icono nombre="check" :tam="19" /></span> Filas correctas (ya limpias)</h2>
            <span class="contador-panel">{{ count($correctos) }}</span>
            <div class="panel-cabecera-extra">
                <small>En "Actualizar" se marca lo que cambia: <span class="valor-antes">antes</span> → <strong class="valor-despues">después</strong>. Lo gris no cambia.</small>
            </div>
        </div>
        <div class="tabla-previa">
            <table>
                <tr>
                    <th>Fila</th>
                    <th>Acción</th>
                    @foreach ($mapa as $campo => $indice)
                        <th>{{ Importador::CAMPOS[$campo] }}</th>
                    @endforeach
                    <th>Avisos</th>
                    <th></th>
                </tr>
                @foreach ($correctos as $n => $reg)
                    <tr class="{{ count($reg['avisos']) > 0 ? 'fila-aviso' : '' }}">
                        <td class="texto-fuerte">{{ $reg['fila'] }}</td>
                        <td>
                            @if (!$reg['existe'])
                                <span class="etiqueta-nuevo">Nuevo</span>
                            @elseif (count($reg['cambios']) > 0)
                                <span class="etiqueta-actualizar">Actualizar</span>
                            @else
                                <span class="etiqueta-igual">Sin cambios</span>
                            @endif
                        </td>
                        @foreach ($mapa as $campo => $indice)
                            <td class="{{ $campo == 'codigo' ? 'codigo' : '' }}">
                                @if (isset($reg['cambios'][$campo]))
                                    {{-- Este dato cambia: antes → después --}}
                                    <span class="valor-antes">{{ Importador::formatearValor($campo, $reg['cambios'][$campo][0]) }}</span>
                                    → <strong class="valor-despues">{{ Importador::formatearValor($campo, $reg['cambios'][$campo][1]) }}</strong>
                                @elseif (!isset($reg['limpio'][$campo]))
                                    <small>(no viene)</small>
                                @elseif ($reg['existe'] && $campo != 'codigo')
                                    <span class="valor-igual">{{ Importador::formatearValor($campo, $reg['limpio'][$campo]) }}</span>
                                @else
                                    {{ Importador::formatearValor($campo, $reg['limpio'][$campo]) }}
                                @endif
                            </td>
                        @endforeach
                        <td>
                            @foreach ($reg['avisos'] as $aviso)
                                <span class="texto-aviso"><x-icono nombre="alerta" :tam="14" /> {{ $aviso }}</span>
                            @endforeach
                        </td>
                        <td>
                            {{-- Devuelve esta fila a la tabla de edición --}}
                            <form method="POST" action="{{ route('importar.editar') }}" class="form-en-linea">
                                @csrf
                                <input type="hidden" name="n" value="{{ $n }}">
                                <button type="submit" class="boton-icono" title="Volver a editar esta fila"
                                        aria-label="Volver a editar la fila {{ $reg['fila'] }}"><x-icono nombre="editar" :tam="16" /></button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </table>
        </div>
    </section>
@endif

{{-- BARRA FINAL: tres formularios distintos (cancelar, volver y confirmar), cada uno a su ruta --}}
<div class="barra-guardar">
    <form method="POST" action="{{ route('importar.cancelar') }}" class="form-en-linea">
        @csrf
        <button type="submit" class="boton boton-claro">Cancelar</button>
    </form>
    <span class="barra-texto">
        @if (count($conErrores) > 0)
            Las <b class="texto-rojo">{{ count($conErrores) }} filas con errores o en edición</b> no se importarán si no las corriges.
        @endif
    </span>
    <form method="POST" action="{{ route('importar.volver') }}" class="form-en-linea">
        @csrf
        <button type="submit" class="boton boton-claro"><x-icono nombre="anterior" :tam="16" /> Volver a columnas</button>
    </form>
    <form method="POST" action="{{ route('importar.confirmar') }}" class="form-en-linea">
        @csrf
        <button type="submit" class="boton" @disabled(count($correctos) == 0)><x-icono nombre="guardar" :tam="16" /> Importar {{ count($correctos) }} filas</button>
    </form>
</div>
@endsection

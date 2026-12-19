@extends('layouts.app')

@section('titulo', 'Borrar proveedor')

@section('contenido')
<div class="titulo-pagina">
    <div>
        <p class="miga">Compras &nbsp;/&nbsp; <a href="{{ route('proveedores.index') }}">Proveedores</a> &nbsp;/&nbsp; Borrar</p>
        <h1>Borrar proveedor</h1>
    </div>
</div>

@if ($motivo)
    {{-- No se puede borrar: se explica por qué y no se enseña el botón --}}
    <section class="panel panel-estrecho">
        <div class="panel-cabecera">
            <h2><x-icono nombre="prohibido" :tam="19" /> No se puede borrar</h2>
        </div>
        <div class="panel-cuerpo texto-confirmar">
            <p><strong>{{ $proveedor->nombre }}</strong></p>
            <p>{{ $motivo }}</p>
        </div>
        <div class="panel-pie">
            <span></span>
            <div class="botones">
                <a href="{{ route('proveedores.show', $proveedor) }}" class="boton boton-claro"><x-icono nombre="volver" :tam="16" /> Volver a la ficha</a>
            </div>
        </div>
    </section>
@else
    {{-- CONFIRMAR BORRADO: esta página solo pregunta; se borra al enviar el formulario (DELETE) --}}
    <form method="POST" action="{{ route('proveedores.destroy', $proveedor) }}" class="panel panel-estrecho panel-peligro">
        @csrf
        @method('DELETE')

        <div class="panel-cabecera">
            <h2><x-icono nombre="borrar" :tam="19" /> ¿Seguro que quieres borrarlo?</h2>
        </div>

        <div class="panel-cuerpo texto-confirmar">
            <p>Vas a borrar al proveedor <strong>{{ $proveedor->nombre }}</strong> ({{ $proveedor->cif }}).</p>
            @if ($numProductos > 0)
                <p>{{ $numProductos == 1 ? '1 producto lo tiene' : $numProductos . ' productos lo tienen' }} como proveedor habitual:
                   se quedarán <b>sin proveedor</b> (no se borran).</p>
            @endif
        </div>

        <div class="panel-pie">
            <span><x-icono nombre="alerta" :tam="16" /> Esta acción no se puede deshacer.</span>
            <div class="botones">
                <a href="{{ route('proveedores.show', $proveedor) }}" class="boton boton-claro">Cancelar</a>
                <button type="submit" class="boton boton-peligro"><x-icono nombre="borrar" :tam="16" /> Sí, borrar</button>
            </div>
        </div>
    </form>
@endif
@endsection

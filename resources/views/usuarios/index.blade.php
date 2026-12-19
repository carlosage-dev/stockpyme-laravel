@extends('layouts.app')

@section('titulo', 'Usuarios')

@section('contenido')
<div class="titulo-pagina">
    <div>
        <p class="miga">Datos &nbsp;/&nbsp; Usuarios</p>
        <h1>Usuarios</h1>
        <p class="subtitulo">Quién puede entrar en StockPyme. Los empleados no ven precios de compra, no cambian productos y no entran en Compras.</p>
    </div>
    <div class="botones-titulo">
        <a href="{{ route('usuarios.create') }}" class="boton"><x-icono nombre="mas" /> Nuevo usuario</a>
    </div>
</div>

@include('partes.mensajes')

<section class="panel">
    <div class="panel-cabecera">
        <h2><x-icono nombre="escudo" :tam="19" /> Usuarios con acceso</h2>
        <span class="contador-panel">{{ $usuarios->count() }}</span>
    </div>

    <div class="tabla-scroll">
        <table class="tabla-fija tabla-usuarios">
            <tr>
                <th>Nombre</th>
                <th>Email</th>
                <th>Rol</th>
                <th>Alta</th>
                <th class="numero">Acciones</th>
            </tr>
            {{-- {{ }} escapa el texto (como htmlspecialchars): nunca se cuela HTML de lo que escribe un usuario --}}
            @foreach ($usuarios as $usu)
                <tr>
                    <td>
                        <span class="usuario-fila">
                            <span class="avatar-mini">{{ $usu->iniciales() }}</span>
                            <span class="texto-fuerte">{{ $usu->nombre }}</span>
                            @if ($usu->is(auth()->user()))
                                <small class="texto-gris">(tú)</small>
                            @endif
                        </span>
                    </td>
                    <td>{{ $usu->email }}</td>
                    <td>
                        @if ($usu->esAdmin())
                            <span class="estado estado-parcial">Administrador</span>
                        @else
                            <span class="estado estado-borrador">Empleado</span>
                        @endif
                    </td>
                    <td class="texto-gris">{{ $usu->fecha_alta->format('d/m/Y') }}</td>
                    <td>
                        <div class="acciones">
                            @if ($usu->estaProtegidoEnLaDemo())
                                {{-- Demo online: los usuarios de prueba no se tocan (ver Usuario::estaProtegidoEnLaDemo) --}}
                                <span class="etiqueta-libre" title="En la demo no se pueden cambiar ni borrar">Usuario de prueba</span>
                                <span class="boton-icono hueco" aria-hidden="true"></span>
                            @else
                                <a href="{{ route('usuarios.edit', $usu) }}" class="boton boton-claro boton-pequeno"><x-icono nombre="editar" :tam="15" /> Editar</a>
                                @if (! $usu->is(auth()->user()))
                                    <a href="{{ route('usuarios.borrar', $usu) }}" class="boton-icono peligro"
                                       title="Borrar" aria-label="Borrar a {{ $usu->nombre }}"><x-icono nombre="borrar" :tam="16" /></a>
                                @else
                                    <!-- Hueco del mismo tamaño para que los botones de todas las filas queden alineados -->
                                    <span class="boton-icono hueco" aria-hidden="true"></span>
                                @endif
                            @endif
                        </div>
                    </td>
                </tr>
            @endforeach
        </table>
    </div>

    <div class="panel-pie">
        <span><x-icono nombre="info" :tam="16" /> Para cambiar la contraseña de alguien, edítalo y escribe una nueva.</span>
    </div>
</section>
@endsection

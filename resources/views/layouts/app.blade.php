{{--
    PLANTILLA COMÚN de todas las páginas (lo que antes eran cabecera.php y pie.php juntos).
    Cada página hace @extends('layouts.app') y rellena los huecos:
      @section('titulo', '...')   -> el título de la pestaña del navegador
      @section('contenido') ... @endsection   -> lo de dentro de la página
--}}
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('titulo', 'Inicio') - StockPyme</title>
    <!-- Fuentes de Google: Plus Jakarta Sans para los textos y JetBrains Mono para los códigos -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500&display=swap" rel="stylesheet">
    <!-- asset() da la dirección completa de un archivo de la carpeta public/ -->
    <link href="{{ asset('css/estilos.css') }}" rel="stylesheet">
</head>
<body>
@auth
    {{-- Con sesión iniciada: barra lateral + contenido. auth()->user() es el usuario conectado --}}
    @php $usuario = auth()->user(); @endphp
    <div class="app">

        <!-- ===================== BARRA LATERAL ===================== -->
        <aside class="lateral">
            <a href="{{ route('inicio') }}" class="marca">
                <span class="marca-logo"><x-icono nombre="paquete" :tam="22" /></span>
                <span>
                    <span class="marca-nombre">StockPyme</span>
                    {{-- Demo online (Render): avisa de que los datos se reinician solos --}}
                    @if (config('app.demo_online'))
                        <span class="marca-lema marca-demo">Demo · se reinicia sola</span>
                    @else
                        <span class="marca-lema">Gestión de stock</span>
                    @endif
                </span>
            </a>

            {{-- request()->routeIs('usuarios.*') = ¿la página actual es alguna de las de usuarios? -> se marca activa --}}
            <nav class="menu" aria-label="Menú principal">
                <span class="menu-seccion">General</span>
                <a href="{{ route('inicio') }}" class="{{ request()->routeIs('inicio') ? 'activo' : '' }}"><x-icono nombre="inicio" :tam="20" /> Inicio</a>

                <span class="menu-seccion">Inventario</span>
                <a href="{{ route('productos.index') }}" class="{{ request()->routeIs('productos.*') ? 'activo' : '' }}"><x-icono nombre="paquete" :tam="20" /> Productos</a>
                <a href="{{ route('movimientos.index') }}" class="{{ request()->routeIs('movimientos.*') ? 'activo' : '' }}"><x-icono nombre="movimientos" :tam="20" /> Movimientos</a>

                <span class="menu-seccion">Ventas</span>
                <a href="{{ route('clientes.index') }}" class="{{ request()->routeIs('clientes.*') ? 'activo' : '' }}"><x-icono nombre="clientes" :tam="20" /> Clientes</a>
                <a href="{{ route('presupuestos.index') }}" class="{{ request()->routeIs('presupuestos.*') ? 'activo' : '' }}"><x-icono nombre="documento" :tam="20" /> Presupuestos</a>
                <a href="{{ route('pedidos.index') }}" class="{{ request()->routeIs('pedidos.*') ? 'activo' : '' }}"><x-icono nombre="carrito" :tam="20" /> Pedidos</a>
                <a href="{{ route('facturas.index') }}" class="{{ request()->routeIs('facturas.*') ? 'activo' : '' }}"><x-icono nombre="factura" :tam="20" /> Facturas</a>

                {{-- Los empleados no ven esta parte (y si escriben la URL, el middleware "admin" los para) --}}
                @if ($usuario->esAdmin())
                    <span class="menu-seccion">Compras</span>
                    <a href="{{ route('proveedores.index') }}" class="{{ request()->routeIs('proveedores.*') ? 'activo' : '' }}"><x-icono nombre="camion" :tam="20" /> Proveedores</a>
                    <a href="{{ route('compras.index') }}" class="{{ request()->routeIs('compras.*') ? 'activo' : '' }}"><x-icono nombre="lista" :tam="20" /> Pedidos a proveedor</a>
                @endif

                <span class="menu-seccion">Datos</span>
                <a href="{{ route('informes') }}" class="{{ request()->routeIs('informes') ? 'activo' : '' }}"><x-icono nombre="grafico" :tam="20" /> Informes</a>
                @if ($usuario->esAdmin())
                    <a href="{{ route('importar') }}" class="{{ request()->routeIs('importar*') ? 'activo' : '' }}"><x-icono nombre="subir" :tam="20" /> Importar Excel</a>
                    <a href="{{ route('usuarios.index') }}" class="{{ request()->routeIs('usuarios.*') ? 'activo' : '' }}"><x-icono nombre="escudo" :tam="20" /> Usuarios</a>
                @endif
            </nav>

            <!-- Usuario conectado y botón para salir (va por POST con su token CSRF) -->
            <div class="usuario-caja">
                <span class="avatar">{{ $usuario->iniciales() }}</span>
                <span class="usuario-datos">
                    <span class="usuario-nombre">{{ $usuario->nombre }}</span>
                    <span class="usuario-rol">{{ $usuario->textoRol() }}</span>
                </span>
                <form method="POST" action="{{ route('logout') }}" class="form-salir">
                    @csrf
                    <button type="submit" class="boton-salir" title="Cerrar sesión" aria-label="Cerrar sesión"><x-icono nombre="salir" /></button>
                </form>
            </div>
        </aside>

        <!-- ===================== CONTENIDO DE LA PÁGINA ===================== -->
        <main class="principal">
            @yield('contenido')
            <footer class="pie">
                StockPyme · Carlos Alberto García Espinoza · {{ date('Y') }}
                @if (config('app.demo_online'))
                    <br>Es una demo: cambia lo que quieras. Cuando lleva un rato sin visitas, se reinicia y los datos vuelven a empezar.
                @endif
            </footer>
        </main>
    </div>
@else
    {{-- Sin sesión (pantalla de login): solo la página, sin barra lateral --}}
    <main class="sin-menu">
        @yield('contenido')
    </main>
@endauth
</body>
</html>

@extends('layouts.app')

@section('titulo', 'Iniciar sesión')

@section('contenido')
<div class="login">

    <!-- IZQUIERDA: presentación de la aplicación -->
    <section class="login-presentacion">
        <div class="login-marca">
            <span class="marca-logo marca-logo-grande"><x-icono nombre="paquete" :tam="24" /></span>
            <span>StockPyme</span>
        </div>

        <div class="login-textos">
            <h1>Controla tu almacén sin pelearte con el Excel</h1>
            <p>Inventario, movimientos de stock, presupuestos, pedidos y facturas en un solo sitio, pensado para pequeñas empresas.</p>
            <ul class="login-ventajas">
                <li><span class="check-redondo"><x-icono nombre="check" :tam="16" /></span> Importa Excels desordenados y revísalos antes de guardar</li>
                <li><span class="check-redondo"><x-icono nombre="check" :tam="16" /></span> Avisos cuando un producto baja del stock mínimo</li>
                <li><span class="check-redondo"><x-icono nombre="check" :tam="16" /></span> Presupuestos, pedidos y facturas en PDF con tu logo</li>
            </ul>
        </div>

        <p class="login-pie">© {{ date('Y') }} StockPyme · Carlos Alberto García Espinoza</p>
    </section>

    <!-- DERECHA: el formulario -->
    <section class="login-zona">
        <div class="login-columna">
            <form method="POST" action="{{ route('login') }}" class="panel login-tarjeta">
                {{-- @csrf pone el campo oculto con el token: Laravel rechaza cualquier POST que no lo lleve --}}
                @csrf

                <div class="panel-cabecera login-cabecera">
                    <h2>Inicia sesión</h2>
                    <p>Accede con tu cuenta de StockPyme</p>
                </div>

                <div class="panel-cuerpo login-campos">
                    {{-- @error('email') ... @enderror: solo se pinta si ese campo ha fallado --}}
                    @error('email')
                        <div class="error"><x-icono nombre="alerta" /> {{ $message }}</div>
                    @enderror

                    <div class="campo">
                        <label for="email">Email</label>
                        {{-- old('email'): lo que había escrito antes de fallar, para no tener que repetirlo --}}
                        <input type="email" name="email" id="email" value="{{ old('email') }}" autofocus>
                    </div>

                    <div class="campo">
                        <label for="password">Contraseña</label>
                        <input type="password" name="password" id="password">
                    </div>
                </div>

                <div class="panel-pie login-botones">
                    <button type="submit" class="boton boton-grande">Entrar</button>
                    <p>¿No puedes entrar? Pide al administrador que restablezca tu contraseña.</p>
                </div>
            </form>

            {{-- MODO DEMO (APP_DEMO=true en el .env): entrar con un clic con los usuarios de prueba --}}
            @if (config('app.demo'))
                <div class="panel login-demo">
                    <div class="panel-cuerpo">
                        <p class="login-demo-titulo"><x-icono nombre="info" :tam="16" /> ¿Solo quieres probarla? Entra con un usuario de prueba:</p>
                        <div class="login-demo-botones">
                            <form method="POST" action="{{ route('login') }}">
                                @csrf
                                <input type="hidden" name="email" value="admin@stockpyme.test">
                                <input type="hidden" name="password" value="demo1234">
                                <button type="submit" class="boton boton-claro"><x-icono nombre="escudo" :tam="16" /> Administrador</button>
                            </form>
                            <form method="POST" action="{{ route('login') }}">
                                @csrf
                                <input type="hidden" name="email" value="empleado@stockpyme.test">
                                <input type="hidden" name="password" value="demo1234">
                                <button type="submit" class="boton boton-claro"><x-icono nombre="persona" :tam="16" /> Empleado</button>
                            </form>
                        </div>
                        <small class="texto-gris">admin@stockpyme.test y empleado@stockpyme.test · contraseña demo1234</small>
                        @if (config('app.demo_online'))
                            <small class="texto-gris">Es una demo: cambia lo que quieras. Cuando lleva un rato sin visitas, se reinicia y los datos vuelven a empezar.</small>
                        @endif
                    </div>
                </div>
            @endif
        </div>
    </section>

</div>
@endsection

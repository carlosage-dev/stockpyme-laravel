@extends('layouts.app')

@section('titulo', 'Informes')

@section('contenido')
<div class="titulo-pagina">
    <div>
        <p class="miga">Datos &nbsp;/&nbsp; Informes</p>
        <h1>Informes</h1>
        <p class="subtitulo">Cómo va el almacén: lo que entra y sale cada mes, lo que más se mueve y cuánto vale el stock.</p>
    </div>
    <div class="botones-titulo">
        <a href="{{ route('productos.exportar') }}" class="boton boton-claro"><x-icono nombre="excel" :tam="17" /> Exportar inventario</a>
    </div>
</div>

@include('partes.mensajes')

{{-- RESUMEN --}}
<div class="tarjetas tarjetas-4">
    <div class="tarjeta">
        <div class="tarjeta-cabecera"><span class="tarjeta-icono"><x-icono nombre="euro" :tam="17" /></span> Valor del stock</div>
        <div class="tarjeta-cuerpo">
            <span class="tarjeta-numero">{{ euros($valorTotal) }}</span>
            <span class="tarjeta-texto">a {{ $textoPrecio }} · {{ $unidadesTotal }} unidades</span>
        </div>
    </div>
    <div class="tarjeta">
        <div class="tarjeta-cabecera"><span class="tarjeta-icono tarjeta-icono-ambar"><x-icono nombre="alerta" :tam="17" /></span> Bajo mínimo</div>
        <div class="tarjeta-cuerpo">
            <span class="tarjeta-numero">{{ $bajoMinimo }}</span>
            <span class="tarjeta-texto">{{ $bajoMinimo == 1 ? 'producto por debajo de su mínimo' : 'productos por debajo de su mínimo' }}</span>
        </div>
    </div>
    <div class="tarjeta">
        <div class="tarjeta-cabecera"><span class="tarjeta-icono"><x-icono nombre="movimientos" :tam="17" /></span> Últimos 30 días</div>
        <div class="tarjeta-cuerpo">
            <span class="tarjeta-numero">{{ $salidas30 }}</span>
            <span class="tarjeta-texto">unidades salidas · {{ $entradas30 }} entradas</span>
        </div>
    </div>
    <div class="tarjeta">
        <div class="tarjeta-cabecera"><span class="tarjeta-icono"><x-icono nombre="documento" :tam="17" /></span> Presupuestos aceptados</div>
        <div class="tarjeta-cuerpo">
            <span class="tarjeta-numero">{{ $tasaAceptacion === null ? '—' : $tasaAceptacion . ' %' }}</span>
            <span class="tarjeta-texto">
                @if ($contestados > 0)
                    {{ $presupuestos['aceptado']['num'] }} de {{ $contestados }} contestados
                @else
                    ningún cliente ha contestado todavía
                @endif
            </span>
        </div>
    </div>
</div>

{{-- GRÁFICOS: cada <canvas> es el lienzo donde Chart.js dibuja. Debajo, los mismos datos en tabla --}}
<div class="rejilla-graficos">

    {{-- 1. Entradas y salidas por mes --}}
    <section class="panel">
        <div class="panel-cabecera">
            <h2><x-icono nombre="movimientos" :tam="19" /> Entradas y salidas por mes</h2>
            <span class="panel-nota">Unidades · últimos 12 meses</span>
        </div>
        <div class="panel-cuerpo">
            @if ($hayMovimientos)
                <div class="grafico-caja">
                    <canvas id="graficoMeses" role="img" aria-label="Gráfico de columnas con las unidades que entran y salen cada mes"></canvas>
                </div>
                <details class="datos-grafico">
                    <summary>Ver los datos en tabla</summary>
                    <table>
                        <tr><th>Mes</th><th class="numero">Entradas</th><th class="numero">Salidas</th></tr>
                        @foreach ($porMes as $fila)
                            <tr><td>{{ $fila['etiqueta'] }}</td><td class="numero">{{ $fila['entradas'] }}</td><td class="numero">{{ $fila['salidas'] }}</td></tr>
                        @endforeach
                    </table>
                </details>
            @else
                <div class="vacio"><p>Todavía no hay movimientos</p>Cuando registres entradas y salidas, aparecerán aquí.</div>
            @endif
        </div>
    </section>

    {{-- 2. Los 10 productos que más salen --}}
    <section class="panel">
        <div class="panel-cabecera">
            <h2><x-icono nombre="paquete" :tam="19" /> Los productos que más salen</h2>
            <span class="panel-nota">Unidades · últimos 12 meses</span>
        </div>
        <div class="panel-cuerpo">
            @if ($masSalidas->isNotEmpty())
                <div class="grafico-caja">
                    <canvas id="graficoMasSalidas" role="img" aria-label="Gráfico de barras con los productos que más unidades han sacado del almacén"></canvas>
                </div>
                <details class="datos-grafico">
                    <summary>Ver los datos en tabla</summary>
                    <table>
                        <tr><th>Producto</th><th class="numero">Unidades</th></tr>
                        @foreach ($masSalidas as $fila)
                            <tr>
                                <td><span class="codigo">{{ $fila->producto->codigo }}</span> {{ $fila->producto->nombre }}</td>
                                <td class="numero">{{ $fila->unidades }}</td>
                            </tr>
                        @endforeach
                    </table>
                </details>
            @else
                <div class="vacio"><p>Todavía no ha salido nada</p>Cuando registres salidas o sirvas pedidos, aparecerán aquí.</div>
            @endif
        </div>
    </section>

    {{-- 3. Valor del stock por categoría --}}
    <section class="panel">
        <div class="panel-cabecera">
            <h2><x-icono nombre="euro" :tam="19" /> Valor del stock por categoría</h2>
            <span class="panel-nota">Stock × {{ $textoPrecio }} · hoy</span>
        </div>
        <div class="panel-cuerpo">
            @if ($valorTotal > 0)
                <div class="grafico-caja">
                    <canvas id="graficoCategorias" role="img" aria-label="Gráfico de barras con lo que vale el stock de cada categoría"></canvas>
                </div>
                <details class="datos-grafico">
                    <summary>Ver los datos en tabla</summary>
                    <table>
                        <tr><th>Categoría</th><th class="numero">Unidades</th><th class="numero">Valor</th></tr>
                        @foreach ($valorCategorias as $fila)
                            <tr>
                                <td>{{ $fila->categoria }}</td>
                                <td class="numero">{{ $fila->unidades }}</td>
                                <td class="numero">{{ euros($fila->valor) }}</td>
                            </tr>
                        @endforeach
                        <tr class="fila-total"><td>Total</td><td class="numero">{{ $unidadesTotal }}</td><td class="numero">{{ euros($valorTotal) }}</td></tr>
                    </table>
                </details>
            @else
                <div class="vacio"><p>No hay stock</p>Cuando des de alta productos con stock, aparecerán aquí.</div>
            @endif
        </div>
    </section>

    {{-- 4. Presupuestos por estado --}}
    <section class="panel">
        <div class="panel-cabecera">
            <h2><x-icono nombre="documento" :tam="19" /> Presupuestos por estado</h2>
            <span class="panel-nota">Número de presupuestos · todos</span>
        </div>
        <div class="panel-cuerpo">
            @if ($hayPresupuestos)
                <div class="grafico-caja">
                    <canvas id="graficoPresupuestos" role="img" aria-label="Gráfico de barras con cuántos presupuestos hay en cada estado"></canvas>
                </div>
                <details class="datos-grafico">
                    <summary>Ver los datos en tabla</summary>
                    <table>
                        <tr><th>Estado</th><th class="numero">Presupuestos</th><th class="numero">Importe</th></tr>
                        @foreach ($presupuestos as $datos)
                            <tr>
                                <td>{{ $datos['texto'] }}</td>
                                <td class="numero">{{ $datos['num'] }}</td>
                                <td class="numero">{{ euros($datos['importe']) }}</td>
                            </tr>
                        @endforeach
                    </table>
                </details>
            @else
                <div class="vacio"><p>Todavía no hay presupuestos</p><a href="{{ route('presupuestos.create') }}">Hacer el primero</a></div>
            @endif
        </div>
    </section>
</div>

{{-- EXPORTAR A EXCEL (GET: solo descargan, no cambian nada) --}}
<section class="panel">
    <div class="panel-cabecera">
        <h2><x-icono nombre="excel" :tam="19" /> Exportar a Excel</h2>
    </div>
    <div class="panel-cuerpo rejilla-exportar">
        <div class="bloque-exportar">
            <h3>Inventario</h3>
            @if (auth()->user()->esAdmin())
                <p>Todos los productos con su categoría, proveedor, stock, mínimo, precios y lo que vale su stock.</p>
            @else
                <p>Todos los productos con su categoría, stock, mínimo, precio de venta y lo que vale su stock.</p>
            @endif
            <a href="{{ route('productos.exportar') }}" class="boton boton-claro"><x-icono nombre="descargar" :tam="17" /> Descargar inventario</a>
        </div>
        <form method="GET" action="{{ route('movimientos.exportar') }}" class="bloque-exportar">
            <h3>Movimientos entre dos fechas</h3>
            <p>Todas las entradas y salidas del periodo, con quién las hizo y sus observaciones.</p>
            <div class="fila-fechas">
                <div class="campo">
                    <label for="desde">Desde</label>
                    <input type="date" name="desde" id="desde" value="{{ today()->startOfYear()->toDateString() }}">
                </div>
                <div class="campo">
                    <label for="hasta">Hasta</label>
                    <input type="date" name="hasta" id="hasta" value="{{ today()->toDateString() }}">
                </div>
                <button type="submit" class="boton boton-claro"><x-icono nombre="descargar" :tam="17" /> Descargar movimientos</button>
            </div>
        </form>
    </div>
</section>

{{-- CHART.JS (guardado en public/js, así funciona sin internet) y los datos que ha preparado InformeController.
     @json convierte el array de PHP en un objeto de JavaScript y cambia < > & ' " por códigos:
     así un nombre de producto nunca puede cerrar esta etiqueta <script> --}}
<script src="{{ asset('js/chart.umd.min.js') }}"></script>
<script>
    const DATOS_INFORMES = @json($datosGraficos);
</script>
<script src="{{ asset('js/informes.js') }}"></script>
@endsection

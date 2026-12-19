<?php

namespace App\Http\Controllers;

use App\Models\Movimiento;
use App\Models\Presupuesto;
use App\Models\Producto;
use Illuminate\Support\Facades\DB;

// INFORMES: tarjetas de resumen y 4 gráficos (Chart.js), más los botones para exportar a Excel.
// Aquí solo se preparan los datos; los gráficos los dibuja public/js/informes.js en el navegador.
// La ven el administrador y el empleado (el empleado ve el stock a precio de venta, no de compra).
class InformeController extends Controller
{
    const MESES = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto',
                   'septiembre', 'octubre', 'noviembre', 'diciembre'];

    // GET /informes
    public function index()
    {
        // Los gráficos de movimientos miran los últimos 12 meses (el actual y los 11 anteriores), desde el día 1
        $inicio = today()->startOfMonth()->subMonths(11);

        // ===================== 1. ENTRADAS Y SALIDAS POR MES =====================
        // Preparo los 12 meses a 0 y luego sumo cada movimiento en su mes
        $porMes = [];
        $mes = $inicio->copy();
        for ($i = 0; $i < 12; $i++) {
            $nombre = self::MESES[$mes->month - 1];
            $porMes[$mes->format('Y-m')] = [              // clave "2026-03"
                'etiqueta' => $nombre . ' ' . $mes->year,    // "marzo 2026" (tabla y tooltip)
                'corta' => mb_substr($nombre, 0, 3),         // "mar" (debajo de las columnas)
                'anio' => $mes->year,
                'entradas' => 0,
                'salidas' => 0,
            ];
            $mes->addMonth();
        }
        $movimientos = Movimiento::where('fecha', '>=', $inicio)->get(['tipo', 'cantidad', 'fecha']);
        foreach ($movimientos as $mov) {
            $clave = $mov->fecha->format('Y-m');
            if (isset($porMes[$clave])) {
                if ($mov->tipo == 'entrada') {
                    $porMes[$clave]['entradas'] += $mov->cantidad;
                } else {
                    $porMes[$clave]['salidas'] += $mov->cantidad;
                }
            }
        }

        // ===================== 2. LOS 10 PRODUCTOS QUE MÁS SALEN =====================
        $masSalidas = Movimiento::with('producto')
            ->selectRaw('id_producto, sum(cantidad) as unidades')
            ->where('tipo', 'salida')
            ->where('fecha', '>=', $inicio)
            ->groupBy('id_producto')
            ->orderByDesc('unidades')->orderBy('id_producto')
            ->limit(10)
            ->get();

        // ===================== 3. VALOR DEL STOCK POR CATEGORÍA =====================
        // El administrador lo ve a precio de compra; un empleado no puede ver el coste, así que a precio de venta
        $precio = 'precio_venta';
        $textoPrecio = 'precio de venta';
        if (auth()->user()->esAdmin()) {
            $precio = 'precio_compra';
            $textoPrecio = 'precio de compra';
        }
        // LEFT JOIN: así salen también los productos sin categoría
        $valorCategorias = DB::table('productos')
            ->leftJoin('categorias', 'productos.id_categoria', '=', 'categorias.id_categoria')
            ->selectRaw("coalesce(categorias.nombre, 'Sin categoría') as categoria, "
                      . "sum(productos.stock * productos.$precio) as valor, sum(productos.stock) as unidades")
            ->groupBy('categorias.id_categoria', 'categorias.nombre')
            ->orderByDesc('valor')
            ->get();
        $valorTotal = 0;
        $unidadesTotal = 0;
        foreach ($valorCategorias as $fila) {
            $valorTotal += $fila->valor;
            $unidadesTotal += $fila->unidades;
        }

        // ===================== 4. PRESUPUESTOS POR ESTADO =====================
        // Los estados sin presupuestos salen con 0
        $presupuestos = [];
        foreach (Presupuesto::ESTADOS as $estado => $texto) {
            $presupuestos[$estado] = ['texto' => $texto, 'num' => 0, 'importe' => 0];
        }
        // OJO: el alias es "cuantos" y no "total", porque "total" ya es una columna de presupuestos
        $filas = Presupuesto::selectRaw('estado, count(*) as cuantos, sum(total) as importe')->groupBy('estado')->get();
        foreach ($filas as $fila) {
            $presupuestos[$fila->estado]['num'] = (int) $fila->cuantos;
            $presupuestos[$fila->estado]['importe'] = (float) $fila->importe;
        }
        // Tasa de aceptación: de los que el cliente ya ha contestado (aceptados + rechazados), cuántos se aceptaron
        $contestados = $presupuestos['aceptado']['num'] + $presupuestos['rechazado']['num'];
        $tasaAceptacion = null;
        if ($contestados > 0) {
            $tasaAceptacion = round($presupuestos['aceptado']['num'] * 100 / $contestados);
        }

        // ===================== TARJETAS =====================
        $bajoMinimo = Producto::bajoMinimo()->count();
        $hace30dias = today()->subDays(30);
        $salidas30 = Movimiento::where('tipo', 'salida')->where('fecha', '>=', $hace30dias)->sum('cantidad');
        $entradas30 = Movimiento::where('tipo', 'entrada')->where('fecha', '>=', $hace30dias)->sum('cantidad');

        // ===================== DATOS PARA LOS GRÁFICOS =====================
        // Se pasan a JavaScript como JSON (en la vista, con @json)
        $datosGraficos = [
            'meses' => ['titulos' => [], 'etiquetas' => [], 'entradas' => [], 'salidas' => []],
            'masSalidas' => ['etiquetas' => [], 'valores' => []],
            'categorias' => ['etiquetas' => [], 'valores' => []],
            'presupuestos' => ['etiquetas' => [], 'valores' => [], 'importes' => []],
        ];
        $primero = true;
        foreach ($porMes as $fila) {
            $datosGraficos['meses']['titulos'][] = $fila['etiqueta'];
            // Debajo de las columnas solo cabe "mar". El año va en una segunda línea en el primer mes y en enero
            // (en Chart.js, una etiqueta que es un array se escribe en varias líneas)
            if ($primero || $fila['corta'] == 'ene') {
                $datosGraficos['meses']['etiquetas'][] = [$fila['corta'], (string) $fila['anio']];
            } else {
                $datosGraficos['meses']['etiquetas'][] = $fila['corta'];
            }
            $datosGraficos['meses']['entradas'][] = $fila['entradas'];
            $datosGraficos['meses']['salidas'][] = $fila['salidas'];
            $primero = false;
        }
        foreach ($masSalidas as $fila) {
            $datosGraficos['masSalidas']['etiquetas'][] = $fila->producto->codigo . ' · ' . $fila->producto->nombre;
            $datosGraficos['masSalidas']['valores'][] = (int) $fila->unidades;
        }
        foreach ($valorCategorias as $fila) {
            $datosGraficos['categorias']['etiquetas'][] = $fila->categoria;
            $datosGraficos['categorias']['valores'][] = round((float) $fila->valor, 2);
        }
        foreach ($presupuestos as $datos) {
            $datosGraficos['presupuestos']['etiquetas'][] = $datos['texto'];
            $datosGraficos['presupuestos']['valores'][] = $datos['num'];
            $datosGraficos['presupuestos']['importes'][] = round($datos['importe'], 2);
        }

        // Para no dibujar un gráfico vacío: ¿hay algo que enseñar?
        $hayMovimientos = array_sum($datosGraficos['meses']['entradas']) + array_sum($datosGraficos['meses']['salidas']) > 0;
        $hayPresupuestos = array_sum($datosGraficos['presupuestos']['valores']) > 0;

        return view('informes.index', compact(
            'porMes', 'masSalidas', 'valorCategorias', 'valorTotal', 'unidadesTotal', 'textoPrecio',
            'presupuestos', 'contestados', 'tasaAceptacion', 'bajoMinimo', 'salidas30', 'entradas30',
            'datosGraficos', 'hayMovimientos', 'hayPresupuestos'
        ));
    }
}

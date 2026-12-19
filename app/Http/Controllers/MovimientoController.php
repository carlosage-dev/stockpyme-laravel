<?php

namespace App\Http\Controllers;

use App\Models\Categoria;
use App\Models\Movimiento;
use App\Models\Producto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

// MOVIMIENTOS DE STOCK: registrar entradas y salidas, y consultar el historial con filtros.
// Lo pueden usar administradores y empleados.
class MovimientoController extends Controller
{
    // GET /movimientos?buscar=CAB-001&categoria=2&desde=2026-12-01&hasta=2026-12-31
    public function index(Request $request)
    {
        $filtros = self::leerFiltros($request);

        // with(): trae el producto y el usuario de todos los movimientos en 2 consultas (no una por fila)
        $movimientos = Movimiento::with(['producto', 'usuario'])
            ->filtrar($filtros)
            ->orderByDesc('fecha')
            ->orderByDesc('id_movimiento')
            ->limit($filtros['hayFiltros'] ? 500 : 20)     // sin filtros, solo los últimos 20
            ->get();

        // Totales de lo que se está viendo (para las tarjetas)
        $entradas = $movimientos->where('tipo', 'entrada');
        $salidas = $movimientos->where('tipo', 'salida');

        return view('movimientos.index', [
            'movimientos' => $movimientos,
            'filtros' => $filtros,
            'numEntradas' => $entradas->count(),
            'totalEntradas' => $entradas->sum('cantidad'),
            'numSalidas' => $salidas->count(),
            'totalSalidas' => $salidas->sum('cantidad'),
            'productos' => Producto::orderBy('codigo')->get(),    // para las sugerencias del buscador
            'categorias' => Categoria::orderBy('nombre')->get(),
        ]);
    }

    // POST /movimientos -> registrar una entrada o una salida
    public function store(Request $request)
    {
        $datos = $request->validate([
            'producto' => 'required',
            'tipo' => 'required|in:entrada,salida',
            'cantidad' => 'required|integer|min:1|max:1000000',
            'observaciones' => 'nullable|max:255',
        ], [
            'producto.required' => 'Elige un producto: escribe parte del código o del nombre y selecciónalo de la lista.',
        ]);

        // El buscador envía "CÓDIGO | Nombre (stock: N)": nos quedamos con el código
        $codigo = codigoDeSugerencia($datos['producto']);
        $producto = Producto::where('codigo', $codigo)->first();
        if (!$producto) {
            return back()->withInput()->withErrors([
                'producto' => "No hay ningún producto con el código \"$codigo\". Escribe parte del nombre y elígelo de la lista de sugerencias.",
            ]);
        }

        $hecho = Movimiento::registrar($producto->id_producto, $datos['tipo'], (int) $datos['cantidad'],
                                       $datos['observaciones'] ?? null, auth()->id());
        if (!$hecho) {
            return back()->withInput()->withErrors([
                'cantidad' => "No hay stock suficiente: de {$producto->codigo} quedan {$producto->stock}.",
            ]);
        }

        return redirect()->route('movimientos.index')->with('ok', 'Movimiento registrado correctamente.');
    }

    // ---------------------------------------------------------------------------------------------

    // Lee y comprueba los filtros de la URL. Si una fecha no vale, se apunta el error y no se usa.
    // Es static porque también la usa ExportarController (el Excel sale con los mismos filtros que la pantalla)
    public static function leerFiltros(Request $request): array
    {
        $filtros = [
            'buscar' => codigoDeSugerencia($request->query('buscar')),   // si eligió una sugerencia, solo el código
            'categoria' => (string) $request->query('categoria', ''),
            'desde' => (string) $request->query('desde', ''),
            'hasta' => (string) $request->query('hasta', ''),
            'errores' => [],
        ];
        if ($filtros['categoria'] != 'sin' && !ctype_digit($filtros['categoria'])) {
            $filtros['categoria'] = '';
        }

        // Validator::make en vez de $request->validate: aquí no queremos volver atrás, solo avisar
        $validador = Validator::make($filtros, [
            'desde' => 'nullable|date_format:Y-m-d',
            'hasta' => 'nullable|date_format:Y-m-d',
        ]);
        if ($validador->fails()) {
            $filtros['errores'] = $validador->errors()->all();
        } elseif ($filtros['desde'] != '' && $filtros['hasta'] != '' && $filtros['desde'] > $filtros['hasta']) {
            // Con el formato AAAA-MM-DD, comparar los textos es comparar las fechas
            $filtros['errores'][] = 'La fecha "desde" no puede ser posterior a "hasta".';
        }
        if (count($filtros['errores']) > 0) {
            $filtros['desde'] = '';
            $filtros['hasta'] = '';
        }

        $filtros['hayFiltros'] = $filtros['buscar'] != '' || $filtros['categoria'] != ''
                              || $filtros['desde'] != '' || $filtros['hasta'] != '';
        return $filtros;
    }
}

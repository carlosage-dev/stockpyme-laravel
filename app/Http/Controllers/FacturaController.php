<?php

namespace App\Http\Controllers;

use App\Documentos\Pdf;
use App\Models\Factura;
use App\Models\PedidoCliente;
use App\Rules\NifValido;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

// FACTURAS: listado, crear desde un pedido servido, detalle, cobro y PDF.
// Las usan el administrador y el empleado (son parte de las ventas).
// Una factura no se edita ni se borra: por eso no hay edit, update ni destroy.
class FacturaController extends Controller
{
    // GET /facturas?buscar=gomez&estado=vencida
    public function index(Request $request)
    {
        $buscar = trim((string) $request->query('buscar', ''));
        $estado = '';
        if (array_key_exists($request->query('estado'), Factura::ESTADOS)) {
            $estado = $request->query('estado');
        }

        $facturas = Factura::with('pedido')->buscar($buscar)->conEstado($estado)
            ->orderByDesc('anio')->orderByDesc('secuencia')
            ->get();

        // Pestañas: cuántas hay de cada estado (con la búsqueda aplicada)
        $totalesEstado = [];
        foreach (array_keys(Factura::ESTADOS) as $est) {
            $totalesEstado[$est] = Factura::buscar($buscar)->conEstado($est)->count();
        }

        // Tarjetas de arriba (de todas las facturas, sin filtros)
        $pendientes = Factura::where('estado', 'pendiente')->get();
        $vencidas = Factura::conEstado('vencida')->get();
        $delMes = Factura::where('fecha', '>=', today()->startOfMonth()->toDateString())->get();
        $meses = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto',
                  'septiembre', 'octubre', 'noviembre', 'diciembre'];
        $resumen = [
            'nombre_mes' => $meses[today()->month - 1],        // "Facturado en diciembre"
            'pendiente' => $pendientes->sum('total'),
            'vencido' => $vencidas->sum('total'),
            'num_vencidas' => $vencidas->count(),
            'mes' => $delMes->sum('total'),
            'num_mes' => $delMes->count(),
        ];

        return view('facturas.index', compact('facturas', 'buscar', 'estado', 'totalesEstado', 'resumen'));
    }

    // GET /pedidos/{pedido}/facturar -> formulario (vencimiento, forma de pago y, si faltan, NIF y dirección)
    public function create(PedidoCliente $pedido)
    {
        if ($pedido->factura) {
            return redirect()->route('facturas.show', $pedido->factura);      // un pedido = una factura
        }
        if (!$pedido->puedeFacturarse()) {
            return $this->noSePuedeFacturar($pedido);
        }

        $pedido->load('lineas');
        return view('facturas.crear', ['pedido' => $pedido, 'totales' => $pedido->calcularTotales()]);
    }

    // POST /pedidos/{pedido}/facturar -> crea la factura y va a verla
    public function store(Request $request, PedidoCliente $pedido)
    {
        if ($pedido->factura) {
            return redirect()->route('facturas.show', $pedido->factura);
        }
        if (!$pedido->puedeFacturarse()) {
            return $this->noSePuedeFacturar($pedido);
        }

        // En una factura el NIF y la dirección del cliente son obligatorios.
        // Si el pedido no los tiene (un cliente de mostrador, por ejemplo), se piden en el formulario.
        $reglas = [
            'vencimiento' => ['required', 'date_format:Y-m-d', 'after_or_equal:today', 'before_or_equal:+1 year'],
            'forma_pago' => ['required', Rule::in(array_keys(Factura::FORMAS_PAGO))],
        ];
        if (!$pedido->cliente_nif) {
            $request->merge(['cliente_nif' => limpiarNif($request->input('cliente_nif'))]);
            $reglas['cliente_nif'] = ['required', 'max:15', new NifValido()];
        }
        if (!$pedido->cliente_direccion) {
            $reglas['cliente_direccion'] = ['required', 'max:255'];
        }
        $datos = $request->validate($reglas);

        // Lo que no se ha pedido en el formulario sale del pedido
        if ($pedido->cliente_nif) {
            $datos['cliente_nif'] = $pedido->cliente_nif;
        }
        if ($pedido->cliente_direccion) {
            $datos['cliente_direccion'] = $pedido->cliente_direccion;
        }

        $factura = $pedido->facturar($datos, auth()->id());
        if (!$factura) {
            return redirect()->route('pedidos.show', $pedido)
                ->withErrors('No se ha podido crear la factura. Puede que otra persona la acabe de crear: revisa el pedido.');
        }
        return redirect()->route('facturas.show', $factura)->with('ok', "Factura {$factura->numero} creada.");
    }

    // GET /facturas/{factura}
    public function show(Factura $factura)
    {
        $factura->load('lineas', 'pedido');
        return view('facturas.show', ['factura' => $factura, 'totales' => $factura->calcularTotales()]);
    }

    // POST /facturas/{factura}/cobro
    //   accion=cobrar + fecha_cobro -> pendiente a cobrada
    //   accion=pendiente            -> deshace el cobro (por si se marcó por error)
    public function cobro(Request $request, Factura $factura)
    {
        if ($request->input('accion') == 'pendiente') {
            if (!$factura->anularCobro()) {
                return redirect()->route('facturas.show', $factura)->withErrors("La factura {$factura->numero} no estaba cobrada.");
            }
            return redirect()->route('facturas.show', $factura)->with('ok', 'Cobro deshecho: la factura vuelve a estar pendiente.');
        }

        // El cobro no puede ser antes de la factura ni en el futuro
        $request->validate([
            'fecha_cobro' => ['required', 'date_format:Y-m-d', 'after_or_equal:' . $factura->fecha->toDateString(), 'before_or_equal:today'],
        ]);
        if (!$factura->cobrar($request->input('fecha_cobro'))) {
            return redirect()->route('facturas.show', $factura)->withErrors("La factura {$factura->numero} ya estaba cobrada.");
        }
        return redirect()->route('facturas.show', $factura)->with('ok', "Factura {$factura->numero} marcada como cobrada.");
    }

    // GET /facturas/{factura}/pdf[?descargar=1]
    public function pdf(Request $request, Factura $factura)
    {
        return Pdf::documento('factura', $factura, $request->has('descargar'));
    }

    // ---------------------------------------------------------------------------------------------

    private function noSePuedeFacturar(PedidoCliente $pedido)
    {
        return redirect()->route('pedidos.show', $pedido)
            ->withErrors("El pedido {$pedido->numero} está " . mb_strtolower($pedido->textoEstado())
                         . ': solo se puede facturar cuando está servido entero.');
    }
}

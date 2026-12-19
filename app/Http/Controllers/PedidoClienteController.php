<?php

namespace App\Http\Controllers;

use App\Documentos\Calculo;
use App\Documentos\Editor;
use App\Documentos\Pdf;
use App\Models\Cliente;
use App\Models\PedidoCliente;
use App\Models\Producto;
use Illuminate\Http\Request;

// PEDIDOS DE CLIENTE: listado, editor (pedido directo, sin presupuesto), detalle, servir, cancelar, PDF y borrado.
// El editor funciona igual que el de presupuestos (App\Documentos\Editor); solo cambian la clave
// del borrador en la sesión, los textos y que los pedidos no tienen validez.
class PedidoClienteController extends Controller
{
    // GET /pedidos?buscar=gomez&estado=pendiente
    public function index(Request $request)
    {
        $buscar = trim((string) $request->query('buscar', ''));
        $estado = array_key_exists($request->query('estado'), PedidoCliente::ESTADOS) ? $request->query('estado') : '';

        // La consulta se va montando por partes: el filtro de estado solo se añade si se ha elegido uno
        $consulta = PedidoCliente::with('presupuesto')->buscar($buscar);
        if ($estado != '') {
            $consulta->where('estado', $estado);
        }
        $pedidos = $consulta->orderByDesc('anio')->orderByDesc('secuencia')->get();

        $totalesEstado = PedidoCliente::buscar($buscar)->selectRaw('estado, count(*) as cuantos')->groupBy('estado')
            ->pluck('cuantos', 'estado')->all() + array_fill_keys(array_keys(PedidoCliente::ESTADOS), 0);

        $hayBorrador = Editor::tieneDatos(session('borrador_pedido'));

        return view('pedidos.index', compact('pedidos', 'buscar', 'estado', 'totalesEstado', 'hayBorrador'));
    }

    // GET /pedidos/create[?cliente=3] -> el editor de un pedido directo
    public function create(Request $request)
    {
        $cliente = $request->has('cliente') ? Cliente::find($request->query('cliente')) : null;
        if ($cliente) {
            $borrador = session('borrador_pedido', Editor::nuevoBorrador());
            Editor::copiarCliente($borrador, $cliente);
            session(['borrador_pedido' => $borrador]);
            return redirect()->route('pedidos.create');
        }

        return $this->editor(session('borrador_pedido', Editor::nuevoBorrador()), null);
    }

    // POST /pedidos -> lo envía CUALQUIER botón del editor de un pedido nuevo
    public function store(Request $request)
    {
        $borrador = session('borrador_pedido', Editor::nuevoBorrador());
        $accion = (string) $request->input('accion', 'intro');

        if ($accion == 'descartar') {
            session()->forget('borrador_pedido');
            return redirect()->route('pedidos.index')->with('ok', 'Se ha descartado el pedido que estabas haciendo.');
        }

        Editor::recogerFormulario($borrador, $request);

        if ($accion == 'guardar') {
            $errores = Editor::validar($borrador, false);          // false: los pedidos no tienen validez
            if (count($errores) == 0) {
                $pedido = new PedidoCliente(['estado' => 'pendiente', 'id_usuario' => auth()->id()]);
                Editor::guardar($pedido, $borrador);
                session()->forget('borrador_pedido');
                return redirect()->route('pedidos.show', $pedido)->with('ok', "Pedido {$pedido->numero} guardado correctamente.");
            }
        } else {
            $errores = Editor::procesarAccion($accion, $borrador, $request);
        }

        session(['borrador_pedido' => $borrador]);
        return Editor::volver(route('pedidos.create'), $accion, $errores, $request);
    }

    // GET /pedidos/{pedido}
    public function show(PedidoCliente $pedido)
    {
        $pedido->load('lineas', 'presupuesto');
        $totales = $pedido->calcularTotales();
        // Las entregas: cada salida de stock hecha al servir este pedido, de la más nueva a la más antigua
        $salidas = $pedido->movimientos()->with('producto', 'usuario')->orderByDesc('fecha')->orderByDesc('id_movimiento')->get();
        $hayCambiosSinGuardar = session()->has('borrador_pedido_' . $pedido->id_pedido_cliente);

        return view('pedidos.show', compact('pedido', 'totales', 'salidas', 'hayCambiosSinGuardar'));
    }

    // GET /pedidos/{pedido}/edit[?cargar=1]
    public function edit(Request $request, PedidoCliente $pedido)
    {
        if (!$pedido->sePuedeEditar()) {
            return $this->noEditable($pedido);
        }

        $clave = 'borrador_pedido_' . $pedido->id_pedido_cliente;
        if ($request->has('cargar') || !session()->has($clave)) {
            session([$clave => Editor::cargarBorrador($pedido)]);
            if ($request->has('cargar')) {
                return redirect()->route('pedidos.edit', $pedido);
            }
        }

        return $this->editor(session($clave), $pedido);
    }

    // PUT /pedidos/{pedido}
    public function update(Request $request, PedidoCliente $pedido)
    {
        $clave = 'borrador_pedido_' . $pedido->id_pedido_cliente;
        if (!$pedido->sePuedeEditar()) {
            session()->forget($clave);
            return $this->noEditable($pedido);
        }
        if (!session()->has($clave)) {
            session([$clave => Editor::cargarBorrador($pedido)]);
            return redirect()->route('pedidos.edit', $pedido)
                ->withErrors('Los cambios sin guardar se han perdido porque la sesión había caducado. Vuelve a hacerlos.');
        }

        $borrador = session($clave);
        $accion = (string) $request->input('accion', 'intro');

        if ($accion == 'descartar') {
            session()->forget($clave);
            return redirect()->route('pedidos.show', $pedido)->with('ok', 'No se ha cambiado nada.');
        }

        Editor::recogerFormulario($borrador, $request);

        if ($accion == 'guardar') {
            $errores = Editor::validar($borrador, false);
            if (count($errores) == 0) {
                if (!Editor::guardar($pedido, $borrador)) {
                    session()->forget($clave);
                    return $this->noEditable($pedido);
                }
                session()->forget($clave);
                return redirect()->route('pedidos.show', $pedido)->with('ok', 'Cambios guardados correctamente.');
            }
        } else {
            $errores = Editor::procesarAccion($accion, $borrador, $request);
        }

        session([$clave => $borrador]);
        return Editor::volver(route('pedidos.edit', $pedido), $accion, $errores, $request);
    }

    // GET /pedidos/{pedido}/servir[?vacio=1] -> qué sale ahora del almacén
    public function servir(Request $request, PedidoCliente $pedido)
    {
        if (!$pedido->puedeServirse()) {
            return redirect()->route('pedidos.show', $pedido)
                ->withErrors("El pedido {$pedido->numero} está " . mb_strtolower($pedido->textoEstado()) . ": ya no queda nada por servir.");
        }

        [$pendientes, $lineasLibres] = $this->lineasParaServir($pedido);

        // Lo que sale por defecto: lo que falta, o el stock que haya si es menos
        // (o todo a 0 con "Empezar con todo a 0": ?vacio=1)
        $salen = [];
        foreach ($pendientes as $linea) {
            $salen[$linea->id_linea] = $request->has('vacio') ? 0 : max(0, min($linea->falta, $linea->stock));
        }
        // ¿Hay algún producto del que no tengamos todo lo que falta?
        $hayFaltaDeStock = false;
        foreach ($pendientes as $linea) {
            if ($linea->stock < $linea->falta) {
                $hayFaltaDeStock = true;
            }
        }

        return view('pedidos.servir', compact('pedido', 'pendientes', 'lineasLibres', 'salen', 'hayFaltaDeStock'));
    }

    // POST /pedidos/{pedido}/servir
    public function registrarServicio(Request $request, PedidoCliente $pedido)
    {
        if (!$pedido->puedeServirse()) {
            return redirect()->route('pedidos.show', $pedido);
        }
        $request->validate(['albaran' => 'nullable|max:100'], ['albaran.max' => 'El número de albarán no puede tener más de 100 caracteres.']);

        [$pendientes] = $this->lineasParaServir($pedido);
        $errores = [];
        $cantidades = [];          // [id_linea => unidades] que se van a servir
        $porProducto = [];         // [id_producto => unidades], por si el mismo producto está en dos líneas

        foreach ($pendientes as $linea) {
            $valor = trim((string) $request->input('sale.' . $linea->id_linea, '0'));
            $valor = ($valor == '') ? '0' : $valor;                // vacío = no sale nada de esa línea

            if (!ctype_digit($valor)) {
                $errores[] = "{$linea->codigo}: lo que sale tiene que ser un número entero (0 si no sale nada).";
            } elseif ($valor > $linea->falta) {
                $errores[] = "{$linea->codigo}: solo faltan {$linea->falta} unidades y has puesto $valor.";
            } elseif ($valor > 0) {
                $cantidades[$linea->id_linea] = (int) $valor;
                $porProducto[$linea->id_producto] = ($porProducto[$linea->id_producto] ?? 0) + (int) $valor;
                // No puede salir más de lo que hay en el almacén (sumando todas las líneas de ese producto)
                if ($porProducto[$linea->id_producto] > $linea->stock) {
                    $errores[] = "{$linea->codigo}: solo hay {$linea->stock} en stock y quieres sacar {$porProducto[$linea->id_producto]}.";
                }
            }
        }

        // Si quedan productos por servir, hay que sacar al menos uno.
        // (Si el pedido solo tiene líneas libres, el botón sirve para marcarlo como servido)
        if (count($errores) == 0 && count($cantidades) == 0 && count($pendientes) > 0) {
            $errores[] = 'No has puesto nada en "Sale ahora": escribe al menos una cantidad mayor que 0.';
        }
        if (count($errores) > 0) {
            return back()->withErrors($errores)->withInput();
        }

        // Las salidas llevan el número del pedido (y el del albarán, si lo hay) en las observaciones
        $albaran = trim((string) $request->input('albaran'));
        $observaciones = "Entrega {$pedido->numero}" . ($albaran != '' ? " · Albarán $albaran" : '');
        $estado = $pedido->servir($cantidades, auth()->id(), $observaciones);

        if (!$estado) {
            return back()->withErrors('No se ha podido servir el pedido. Puede que el stock o el pedido hayan cambiado mientras tanto: revísalo y vuelve a intentarlo.');
        }
        $mensaje = $estado == 'servido' ? 'Pedido servido entero.' : 'Entrega registrada: el pedido queda servido en parte.';
        return redirect()->route('pedidos.show', $pedido)->with('ok', $mensaje);
    }

    // GET /pedidos/{pedido}/cancelar -> pide confirmación
    public function confirmarCancelacion(PedidoCliente $pedido)
    {
        if (!$pedido->estaPendiente()) {
            return $this->noEditable($pedido);
        }
        return view('pedidos.cancelar', compact('pedido'));
    }

    // POST /pedidos/{pedido}/cancelar
    public function cancelar(PedidoCliente $pedido)
    {
        if (!$pedido->cancelar()) {
            return $this->noEditable($pedido);
        }
        session()->forget('borrador_pedido_' . $pedido->id_pedido_cliente);     // si había cambios a medias, ya no sirven
        return redirect()->route('pedidos.show', $pedido)->with('ok', "Pedido {$pedido->numero} cancelado.");
    }

    // GET /pedidos/{pedido}/pdf[?descargar=1]
    public function pdf(Request $request, PedidoCliente $pedido)
    {
        return Pdf::documento('pedido', $pedido, $request->has('descargar'));
    }

    // GET /pedidos/{pedido}/borrar -> pide confirmación
    public function confirmarBorrado(PedidoCliente $pedido)
    {
        if (!$pedido->estaPendiente()) {
            return $this->noEditable($pedido);
        }
        return view('pedidos.borrar', compact('pedido'));
    }

    // DELETE /pedidos/{pedido}
    public function destroy(PedidoCliente $pedido)
    {
        // Solo si está pendiente: si ya ha salido algo del almacén, el pedido se queda (con su historial)
        if (!$pedido->estaPendiente()) {
            return $this->noEditable($pedido);
        }
        $pedido->delete();
        session()->forget('borrador_pedido_' . $pedido->id_pedido_cliente);
        $mensaje = "Pedido {$pedido->numero} borrado correctamente."
                 . ($pedido->vieneDePresupuesto() ? ' Su presupuesto se puede volver a enviar a pedido.' : '');
        return redirect()->route('pedidos.index')->with('ok', $mensaje);
    }

    // ---------------------------------------------------------------------------------------------

    // Productos del pedido a los que todavía les falta algo, con el stock que hay ahora.
    // Las líneas libres (mano de obra, portes...) no salen del almacén: solo se cuentan para avisar.
    // Devuelve [líneas pendientes, número de líneas libres]
    private function lineasParaServir(PedidoCliente $pedido): array
    {
        $lineas = $pedido->lineas()->with('producto')->get();
        $pendientes = [];
        $lineasLibres = 0;
        foreach ($lineas as $linea) {
            if ($linea->tipo == 'libre') {
                $lineasLibres++;
            } elseif ($linea->tipo == 'producto' && $linea->cantidad_servida < $linea->cantidad) {
                // Las cantidades de producto son enteras, pero la columna es decimal ("10.00"): (int) las deja en 10
                $linea->falta = (int) $linea->cantidad - (int) $linea->cantidad_servida;
                $linea->stock = (int) $linea->producto->stock;
                $pendientes[] = $linea;
            }
        }
        return [$pendientes, $lineasLibres];
    }

    private function editor(array $borrador, ?PedidoCliente $pedido)
    {
        return view('documentos.editor', [
            'borrador' => $borrador,
            'totales' => Calculo::totales($borrador['lineas']),
            'clientes' => Cliente::orderBy('nombre')->get(),
            'productos' => Producto::orderBy('codigo')->get(),
            'editor' => [
                'documento' => 'pedido',
                'numero' => $pedido?->numero,
                'accion' => $pedido ? route('pedidos.update', $pedido) : route('pedidos.store'),
                'urlVolver' => $pedido ? route('pedidos.show', $pedido) : route('pedidos.index'),
                'textoVolver' => $pedido ? 'Volver al pedido' : 'Volver a pedidos',
                'conValidez' => false,
            ],
        ]);
    }

    private function noEditable(PedidoCliente $pedido)
    {
        return redirect()->route('pedidos.show', $pedido)
            ->withErrors("El pedido {$pedido->numero} está " . mb_strtolower($pedido->textoEstado()) . ": solo se pueden cambiar, cancelar o borrar los pedidos pendientes.");
    }
}

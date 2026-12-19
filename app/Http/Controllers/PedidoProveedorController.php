<?php

namespace App\Http\Controllers;

use App\Documentos\Calculo;
use App\Documentos\Editor;
use App\Documentos\Pdf;
use App\Models\PedidoProveedor;
use App\Models\Producto;
use App\Models\Proveedor;
use Illuminate\Http\Request;

// PEDIDOS A PROVEEDOR (compras): listado, editor, detalle, enviar, recibir, cancelar, cerrar, PDF y borrado.
// Solo administradores (ver routes/web.php). La dirección es /compras y {compra} es el id del pedido.
//
// El editor es el mismo que el de presupuestos y pedidos (App\Documentos\Editor) con un borrador
// "de compra" (Editor::nuevoBorradorCompra): proveedor en vez de cliente, precio de compra y sin líneas libres.
class PedidoProveedorController extends Controller
{
    // GET /compras?buscar=centro&estado=enviado
    public function index(Request $request)
    {
        $buscar = trim((string) $request->query('buscar', ''));
        $estado = '';
        if (array_key_exists($request->query('estado'), PedidoProveedor::ESTADOS)) {
            $estado = $request->query('estado');
        }

        // La consulta se va montando por partes: el filtro de estado solo se añade si se ha elegido uno
        $consulta = PedidoProveedor::with('proveedor')->buscar($buscar);
        if ($estado != '') {
            $consulta->where('estado', $estado);
        }
        $pedidos = $consulta->orderByDesc('anio')->orderByDesc('secuencia')->get();

        // Pestañas: cuántos hay de cada estado (con la búsqueda aplicada); los que no salen, a 0
        $totalesEstado = PedidoProveedor::buscar($buscar)->selectRaw('estado, count(*) as cuantos')->groupBy('estado')
            ->pluck('cuantos', 'estado')->all() + array_fill_keys(array_keys(PedidoProveedor::ESTADOS), 0);

        // Tarjetas: importe de la lista y de lo que sigue esperando mercancía
        $importeLista = 0;
        $importeEsperando = 0;
        foreach ($pedidos as $ped) {
            $importeLista += $ped->total;
            if ($ped->esperandoMercancia()) {
                $importeEsperando += $ped->total;
            }
        }

        $hayBorrador = Editor::tieneDatos(session('borrador_compra'));

        return view('compras.index', compact('pedidos', 'buscar', 'estado', 'totalesEstado',
            'importeLista', 'importeEsperando', 'hayBorrador'));
    }

    // GET /compras/create                 -> el editor de un pedido nuevo
    // GET /compras/create?proveedor=2     -> con ese proveedor ya elegido (desde su ficha)
    // GET /compras/create?bajo_minimo=2   -> con sus productos bajo mínimo ya añadidos
    public function create(Request $request)
    {
        if ($request->has('bajo_minimo')) {
            return $this->prepararBajoMinimo($request->query('bajo_minimo'));
        }

        if ($request->has('proveedor')) {
            $proveedor = Proveedor::find($request->query('proveedor'));
            if ($proveedor) {
                $borrador = session('borrador_compra', Editor::nuevoBorradorCompra());
                Editor::copiarProveedor($borrador, $proveedor);
                session(['borrador_compra' => $borrador]);
            }
            return redirect()->route('compras.create');      // quito ?proveedor=2 de la dirección
        }

        return $this->editor(session('borrador_compra', Editor::nuevoBorradorCompra()), null);
    }

    // POST /compras -> lo envía CUALQUIER botón del editor de un pedido nuevo
    public function store(Request $request)
    {
        $borrador = session('borrador_compra', Editor::nuevoBorradorCompra());
        $accion = (string) $request->input('accion', 'intro');

        if ($accion == 'descartar') {
            session()->forget('borrador_compra');
            return redirect()->route('compras.index')->with('ok', 'Se ha descartado el pedido que estabas haciendo.');
        }

        Editor::recogerFormulario($borrador, $request);

        if ($accion == 'guardar') {
            $errores = Editor::validar($borrador, false);          // false: los pedidos no tienen validez
            if (count($errores) == 0) {
                // Se guarda como BORRADOR: todavía no se le ha mandado al proveedor
                $pedido = new PedidoProveedor(['estado' => 'borrador', 'id_usuario' => auth()->id()]);
                Editor::guardar($pedido, $borrador);
                session()->forget('borrador_compra');
                return redirect()->route('compras.show', $pedido)->with('ok', "Pedido {$pedido->numero} guardado como borrador.");
            }
        } else {
            $errores = Editor::procesarAccion($accion, $borrador, $request);
        }

        session(['borrador_compra' => $borrador]);
        return Editor::volver(route('compras.create'), $accion, $errores, $request);
    }

    // GET /compras/{compra}
    public function show(PedidoProveedor $compra)
    {
        $compra->load('lineas', 'proveedor');
        $totales = $compra->calcularTotales();
        // Las recepciones: cada entrada de stock hecha con este pedido, de la más nueva a la más antigua
        $entradas = $compra->movimientos()->with('producto', 'usuario')->orderByDesc('fecha')->orderByDesc('id_movimiento')->get();
        $hayCambiosSinGuardar = session()->has('borrador_compra_' . $compra->id_pedido_proveedor);

        return view('compras.show', ['pedido' => $compra, 'totales' => $totales, 'entradas' => $entradas,
                                     'hayCambiosSinGuardar' => $hayCambiosSinGuardar]);
    }

    // GET /compras/{compra}/edit[?cargar=1]
    public function edit(Request $request, PedidoProveedor $compra)
    {
        if (!$compra->sePuedeEditar()) {
            return $this->noEditable($compra);
        }

        $clave = 'borrador_compra_' . $compra->id_pedido_proveedor;
        if ($request->has('cargar') || !session()->has($clave)) {
            session([$clave => Editor::cargarBorrador($compra)]);
            if ($request->has('cargar')) {
                return redirect()->route('compras.edit', $compra);
            }
        }

        return $this->editor(session($clave), $compra);
    }

    // PUT /compras/{compra}
    public function update(Request $request, PedidoProveedor $compra)
    {
        $clave = 'borrador_compra_' . $compra->id_pedido_proveedor;
        if (!$compra->sePuedeEditar()) {
            session()->forget($clave);
            return $this->noEditable($compra);
        }
        if (!session()->has($clave)) {
            session([$clave => Editor::cargarBorrador($compra)]);
            return redirect()->route('compras.edit', $compra)
                ->withErrors('Los cambios sin guardar se han perdido porque la sesión había caducado. Vuelve a hacerlos.');
        }

        $borrador = session($clave);
        $accion = (string) $request->input('accion', 'intro');

        if ($accion == 'descartar') {
            session()->forget($clave);
            return redirect()->route('compras.show', $compra)->with('ok', 'No se ha cambiado nada.');
        }

        Editor::recogerFormulario($borrador, $request);

        if ($accion == 'guardar') {
            $errores = Editor::validar($borrador, false);
            if (count($errores) == 0) {
                $guardado = Editor::guardar($compra, $borrador);
                session()->forget($clave);
                if (!$guardado) {
                    return $this->noEditable($compra);
                }
                return redirect()->route('compras.show', $compra)->with('ok', 'Cambios guardados correctamente.');
            }
        } else {
            $errores = Editor::procesarAccion($accion, $borrador, $request);
        }

        session([$clave => $borrador]);
        return Editor::volver(route('compras.edit', $compra), $accion, $errores, $request);
    }

    // POST /compras/{compra}/enviar -> borrador -> enviado (ya no se puede editar)
    public function enviar(PedidoProveedor $compra)
    {
        if (!$compra->cambiarEstado('borrador', 'enviado')) {
            return $this->noEditable($compra);
        }
        session()->forget('borrador_compra_' . $compra->id_pedido_proveedor);     // si había cambios a medias, ya no sirven
        return redirect()->route('compras.show', $compra)
            ->with('ok', "Pedido {$compra->numero} marcado como enviado. Cuando llegue la mercancía, registra la recepción.");
    }

    // GET /compras/{compra}/recibir[?vacio=1] -> qué ha llegado
    public function recibir(Request $request, PedidoProveedor $compra)
    {
        if (!$compra->esperandoMercancia()) {
            return $this->noEsperaMercancia($compra);
        }

        $pendientes = $this->lineasPendientes($compra);

        // Lo que llega por defecto: todo lo que falta (o todo a 0 con "Empezar con todo a 0": ?vacio=1)
        $llegan = [];
        foreach ($pendientes as $linea) {
            if ($request->has('vacio')) {
                $llegan[$linea->id_linea] = 0;
            } else {
                $llegan[$linea->id_linea] = $linea->falta;
            }
        }

        return view('compras.recibir', ['pedido' => $compra, 'pendientes' => $pendientes, 'llegan' => $llegan]);
    }

    // POST /compras/{compra}/recibir
    public function registrarRecepcion(Request $request, PedidoProveedor $compra)
    {
        if (!$compra->esperandoMercancia()) {
            return $this->noEsperaMercancia($compra);
        }
        $request->validate(['albaran' => 'nullable|max:100']);

        $pendientes = $this->lineasPendientes($compra);
        $errores = [];
        $cantidades = [];          // [id_linea => unidades] que se van a registrar

        // Los campos se llaman llega[id_linea]: $request->input('llega.7') es lo que llega de la línea 7
        foreach ($pendientes as $linea) {
            $valor = trim((string) $request->input('llega.' . $linea->id_linea, '0'));
            if ($valor == '') {
                $valor = '0';                  // vacío = no ha llegado nada de esa línea
            }

            if (!ctype_digit($valor)) {
                $errores[] = "{$linea->codigo}: lo que llega tiene que ser un número entero (0 si no ha llegado nada).";
            } elseif ($valor > $linea->falta) {
                $errores[] = "{$linea->codigo}: solo faltan {$linea->falta} unidades y has puesto $valor.";
            } elseif ($valor > 0) {
                $cantidades[$linea->id_linea] = (int) $valor;
            }
        }

        if (count($errores) == 0 && count($cantidades) == 0) {
            $errores[] = 'No has puesto nada en "Llega ahora": escribe al menos una cantidad mayor que 0.';
        }
        if (count($errores) > 0) {
            return back()->withErrors($errores)->withInput();
        }

        // Las entradas llevan el número del pedido (y el del albarán, si lo hay) en las observaciones
        $albaran = trim((string) $request->input('albaran'));
        $observaciones = "Recepción {$compra->numero}";
        if ($albaran != '') {
            $observaciones .= " · Albarán $albaran";
        }
        $estado = $compra->recibir($cantidades, auth()->id(), $observaciones);

        if (!$estado) {
            return back()->withErrors('No se ha podido registrar la recepción. Puede que otra persona la haya registrado a la vez: vuelve al pedido y revísalo.');
        }
        if ($estado == 'recibido') {
            $mensaje = 'Recepción registrada: ha llegado todo y ya está en el stock.';
        } else {
            $mensaje = 'Recepción registrada: lo que ha llegado ya está en el stock. El pedido queda recibido en parte.';
        }
        return redirect()->route('compras.show', $compra)->with('ok', $mensaje);
    }

    // GET /compras/{compra}/cancelar -> pide confirmación (solo enviado: no ha llegado nada)
    public function confirmarCancelacion(PedidoProveedor $compra)
    {
        if (!$compra->puedeCancelarse()) {
            return $this->noSePuede($compra, 'cancelar (solo los enviados a los que no ha llegado nada)');
        }
        return view('compras.cerrar', ['pedido' => $compra, 'esCierre' => false, 'faltas' => []]);
    }

    // POST /compras/{compra}/cancelar
    public function cancelar(PedidoProveedor $compra)
    {
        if (!$compra->cambiarEstado('enviado', 'cancelado')) {
            return $this->noSePuede($compra, 'cancelar (solo los enviados a los que no ha llegado nada)');
        }
        return redirect()->route('compras.show', $compra)->with('ok', "Pedido {$compra->numero} cancelado.");
    }

    // GET /compras/{compra}/cerrar -> pide confirmación (solo recibido en parte)
    public function confirmarCierre(PedidoProveedor $compra)
    {
        if (!$compra->puedeCerrarse()) {
            return $this->noSePuede($compra, 'cerrar con faltas (solo los recibidos en parte)');
        }
        return view('compras.cerrar', ['pedido' => $compra, 'esCierre' => true, 'faltas' => $this->lineasPendientes($compra)]);
    }

    // POST /compras/{compra}/cerrar -> lo que falta ya no se espera. No toca el stock.
    public function cerrar(PedidoProveedor $compra)
    {
        if (!$compra->cambiarEstado('parcial', 'cerrado')) {
            return $this->noSePuede($compra, 'cerrar con faltas (solo los recibidos en parte)');
        }
        return redirect()->route('compras.show', $compra)->with('ok', "Pedido {$compra->numero} cerrado: lo que faltaba ya no se espera.");
    }

    // GET /compras/{compra}/pdf[?descargar=1]
    public function pdf(Request $request, PedidoProveedor $compra)
    {
        return Pdf::documento('compra', $compra, $request->has('descargar'));
    }

    // GET /compras/{compra}/borrar -> pide confirmación (solo borradores)
    public function confirmarBorrado(PedidoProveedor $compra)
    {
        if (!$compra->esBorrador()) {
            return $this->noEditable($compra);
        }
        return view('compras.borrar', ['pedido' => $compra]);
    }

    // DELETE /compras/{compra}
    public function destroy(PedidoProveedor $compra)
    {
        // Solo un borrador: si ya se ha mandado al proveedor, se queda (como mucho, se cancela)
        if (!$compra->esBorrador()) {
            return $this->noEditable($compra);
        }
        $compra->delete();          // sus líneas se borran solas (cascadeOnDelete en la migración)
        session()->forget('borrador_compra_' . $compra->id_pedido_proveedor);
        return redirect()->route('compras.index')->with('ok', "Pedido {$compra->numero} borrado correctamente.");
    }

    // ---------------------------------------------------------------------------------------------

    // PEDIDO DESDE BAJO MÍNIMO: prepara el borrador con los productos de ese proveedor bajo el mínimo.
    // Se repone hasta el DOBLE del mínimo, restando el stock y lo que ya está pedido y no ha llegado
    // (pedidos en borrador, enviados o recibidos en parte), para no pedir dos veces lo mismo.
    private function prepararBajoMinimo($idProveedor)
    {
        $proveedor = Proveedor::find($idProveedor);
        if (!$proveedor) {
            return redirect()->route('productos.index')->withErrors('No existe ese proveedor.');
        }

        // Si ya hay un pedido nuevo a medias no lo piso: que lo guarde o lo descarte antes
        if (Editor::tieneDatos(session('borrador_compra'))) {
            return redirect()->route('compras.create')
                ->withErrors('Ya tienes un pedido a proveedor a medias. Guárdalo o descártalo antes de preparar otro.');
        }

        $borrador = Editor::nuevoBorradorCompra();
        Editor::copiarProveedor($borrador, $proveedor);

        foreach ($proveedor->productos()->bajoMinimo()->orderBy('codigo')->get() as $producto) {
            $cantidad = $producto->stock_minimo * 2 - $producto->stock - $this->unidadesYaPedidas($producto);
            if ($cantidad > 0) {
                $borrador['lineas'][] = [
                    'tipo' => 'producto',
                    'id_producto' => $producto->id_producto,
                    'codigo' => $producto->codigo,
                    'descripcion' => $producto->nombre,
                    'cantidad' => (string) $cantidad,
                    'precio_unitario' => (string) $producto->precio_compra,
                    'descuento' => '0',
                    'iva' => (string) Editor::IVA_GENERAL,
                ];
            }
        }

        if (count($borrador['lineas']) == 0) {
            return redirect()->route('compras.index')
                ->withErrors("Los productos bajo mínimo de {$proveedor->nombre} ya están pedidos: falta que lleguen.");
        }

        session(['borrador_compra' => $borrador]);
        return redirect()->route('compras.create')->with('ok', 'He añadido ' . count($borrador['lineas'])
            . ' producto(s) bajo mínimo. La cantidad repone hasta el doble del mínimo y descuenta lo que ya está pedido. Cámbiala si quieres y guarda.');
    }

    // Unidades de un producto pedidas a proveedores que todavía no han llegado
    private function unidadesYaPedidas(Producto $producto): int
    {
        $lineas = $producto->lineasCompra()
            ->whereHas('pedido', function ($q) {
                $q->whereIn('estado', ['borrador', 'enviado', 'parcial']);
            })
            ->get();

        $unidades = 0;
        foreach ($lineas as $linea) {
            $unidades += $linea->cantidad - $linea->cantidad_recibida;
        }
        return $unidades;
    }

    // Líneas de producto a las que todavía les falta algo por llegar (con $linea->falta calculado)
    private function lineasPendientes(PedidoProveedor $pedido): array
    {
        $pendientes = [];
        foreach ($pedido->lineas as $linea) {
            if ($linea->tipo == 'producto' && $linea->cantidad_recibida < $linea->cantidad) {
                $linea->falta = $linea->cantidad - $linea->cantidad_recibida;
                $pendientes[] = $linea;
            }
        }
        return $pendientes;
    }

    private function editor(array $borrador, ?PedidoProveedor $pedido)
    {
        $numero = null;
        $accion = route('compras.store');
        $urlVolver = route('compras.index');
        $textoVolver = 'Volver a pedidos';
        if ($pedido) {
            $numero = $pedido->numero;
            $accion = route('compras.update', $pedido);
            $urlVolver = route('compras.show', $pedido);
            $textoVolver = 'Volver al pedido';
        }

        return view('documentos.editor', [
            'borrador' => $borrador,
            'totales' => Calculo::totales($borrador['lineas']),
            'proveedores' => Proveedor::orderBy('nombre')->get(),
            'productos' => Producto::orderBy('codigo')->get(),
            'editor' => [
                'documento' => 'pedido a proveedor',
                'numero' => $numero,
                'accion' => $accion,
                'urlVolver' => $urlVolver,
                'textoVolver' => $textoVolver,
                'conValidez' => false,
            ],
        ]);
    }

    private function noEditable(PedidoProveedor $pedido)
    {
        return redirect()->route('compras.show', $pedido)
            ->withErrors("El pedido {$pedido->numero} está " . mb_strtolower($pedido->textoEstado())
                         . ': solo se pueden cambiar, enviar o borrar los borradores.');
    }

    private function noEsperaMercancia(PedidoProveedor $pedido)
    {
        if ($pedido->esBorrador()) {
            $texto = "El pedido {$pedido->numero} es un borrador: primero mándaselo al proveedor y márcalo como enviado.";
        } else {
            $texto = "El pedido {$pedido->numero} está " . mb_strtolower($pedido->textoEstado()) . ': ya no se espera mercancía.';
        }
        return redirect()->route('compras.show', $pedido)->withErrors($texto);
    }

    private function noSePuede(PedidoProveedor $pedido, string $que)
    {
        return redirect()->route('compras.show', $pedido)
            ->withErrors("El pedido {$pedido->numero} está " . mb_strtolower($pedido->textoEstado()) . ": solo se pueden $que.");
    }
}

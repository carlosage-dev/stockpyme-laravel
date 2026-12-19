<?php

namespace App\Http\Controllers;

use App\Documentos\Calculo;
use App\Documentos\Editor;
use App\Documentos\Pdf;
use App\Models\Cliente;
use App\Models\Presupuesto;
use App\Models\Producto;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

// PRESUPUESTOS: listado, editor (nuevo y editar), detalle, estados, enviar a pedido, PDF y borrado.
// El editor trabaja con un BORRADOR en la sesión: ver App\Documentos\Editor.
class PresupuestoController extends Controller
{
    // GET /presupuestos?buscar=perez&estado=enviado
    public function index(Request $request)
    {
        $buscar = trim((string) $request->query('buscar', ''));
        $estado = array_key_exists($request->query('estado'), Presupuesto::ESTADOS) ? $request->query('estado') : '';

        // La consulta se va montando por partes: el filtro de estado solo se añade si se ha elegido uno
        $consulta = Presupuesto::with('pedido')->buscar($buscar);
        if ($estado != '') {
            $consulta->where('estado', $estado);
        }
        $presupuestos = $consulta->orderByDesc('anio')->orderByDesc('secuencia')->get();

        // Pestañas: cuántos hay de cada estado (con la búsqueda aplicada)
        // pluck('cuantos', 'estado') -> ['borrador' => 2, 'enviado' => 1]; los que no salen, a 0
        // (no se llama "total" porque ya hay una columna total, con 2 decimales, y saldría "2.00")
        $totalesEstado = Presupuesto::buscar($buscar)->selectRaw('estado, count(*) as cuantos')->groupBy('estado')
            ->pluck('cuantos', 'estado')->all() + array_fill_keys(array_keys(Presupuesto::ESTADOS), 0);

        $hayBorrador = Editor::tieneDatos(session('borrador_presupuesto'));

        return view('presupuestos.index', compact('presupuestos', 'buscar', 'estado', 'totalesEstado', 'hayBorrador'));
    }

    // GET /presupuestos/create[?cliente=3] -> el editor de un presupuesto nuevo
    public function create(Request $request)
    {
        // Desde la ficha de un cliente: se empieza con ese cliente puesto
        $cliente = $request->has('cliente') ? Cliente::find($request->query('cliente')) : null;
        if ($cliente) {
            $borrador = session('borrador_presupuesto', Editor::nuevoBorrador());
            Editor::copiarCliente($borrador, $cliente);
            session(['borrador_presupuesto' => $borrador]);
            return redirect()->route('presupuestos.create');        // quita ?cliente=3 de la URL
        }

        return $this->editor(session('borrador_presupuesto', Editor::nuevoBorrador()), null);
    }

    // POST /presupuestos -> lo envía CUALQUIER botón del editor de un presupuesto nuevo
    public function store(Request $request)
    {
        $borrador = session('borrador_presupuesto', Editor::nuevoBorrador());
        $accion = (string) $request->input('accion', 'intro');

        if ($accion == 'descartar') {
            session()->forget('borrador_presupuesto');
            return redirect()->route('presupuestos.index')->with('ok', 'Se ha descartado el presupuesto que estabas haciendo.');
        }

        // 1. Guardar en el borrador todo lo escrito, pulse el botón que pulse
        Editor::recogerFormulario($borrador, $request);

        if ($accion == 'guardar') {
            // 2a. Guardar en la BD
            $errores = Editor::validar($borrador, true);
            if (count($errores) == 0) {
                $presupuesto = new Presupuesto(['estado' => 'borrador', 'id_usuario' => auth()->id()]);
                Editor::guardar($presupuesto, $borrador);
                session()->forget('borrador_presupuesto');          // el borrador ya no hace falta
                return redirect()->route('presupuestos.show', $presupuesto)
                    ->with('ok', "Presupuesto {$presupuesto->numero} guardado correctamente.");
            }
        } else {
            // 2b. Hacer lo que pide el botón (añadir línea, subir, bajar, quitar, elegir cliente...)
            $errores = Editor::procesarAccion($accion, $borrador, $request);
        }

        session(['borrador_presupuesto' => $borrador]);
        return Editor::volver(route('presupuestos.create'), $accion, $errores, $request);
    }

    // GET /presupuestos/{presupuesto}
    public function show(Presupuesto $presupuesto)
    {
        $presupuesto->load('lineas', 'pedido');
        $totales = $presupuesto->calcularTotales();
        $hayCambiosSinGuardar = session()->has('borrador_presupuesto_' . $presupuesto->id_presupuesto);

        return view('presupuestos.show', compact('presupuesto', 'totales', 'hayCambiosSinGuardar'));
    }

    // GET /presupuestos/{presupuesto}/edit[?cargar=1] -> el editor con el presupuesto
    public function edit(Request $request, Presupuesto $presupuesto)
    {
        if (!$presupuesto->sePuedeEditar()) {
            return $this->noEditable($presupuesto);
        }

        // Cada presupuesto que se edita tiene su propio borrador: "borrador_presupuesto_3".
        // Se carga de la BD al pulsar "Editar" (?cargar=1) o si todavía no existe.
        $clave = 'borrador_presupuesto_' . $presupuesto->id_presupuesto;
        if ($request->has('cargar') || !session()->has($clave)) {
            session([$clave => Editor::cargarBorrador($presupuesto)]);
            if ($request->has('cargar')) {
                return redirect()->route('presupuestos.edit', $presupuesto);   // quita ?cargar de la URL
            }
        }

        return $this->editor(session($clave), $presupuesto);
    }

    // PUT /presupuestos/{presupuesto} -> lo envía cualquier botón del editor de un presupuesto guardado
    public function update(Request $request, Presupuesto $presupuesto)
    {
        $clave = 'borrador_presupuesto_' . $presupuesto->id_presupuesto;
        if (!$presupuesto->sePuedeEditar()) {
            session()->forget($clave);
            return $this->noEditable($presupuesto);
        }
        if (!session()->has($clave)) {
            // La sesión ha caducado (o se ha cerrado) y con ella el borrador: se vuelve a cargar de la BD
            session([$clave => Editor::cargarBorrador($presupuesto)]);
            return redirect()->route('presupuestos.edit', $presupuesto)
                ->withErrors('Los cambios sin guardar se han perdido porque la sesión había caducado. Vuelve a hacerlos.');
        }

        $borrador = session($clave);
        $accion = (string) $request->input('accion', 'intro');

        if ($accion == 'descartar') {
            session()->forget($clave);
            return redirect()->route('presupuestos.show', $presupuesto)->with('ok', 'No se ha cambiado nada.');
        }

        Editor::recogerFormulario($borrador, $request);

        if ($accion == 'guardar') {
            $errores = Editor::validar($borrador, true);
            if (count($errores) == 0) {
                if (!Editor::guardar($presupuesto, $borrador)) {
                    session()->forget($clave);
                    return $this->noEditable($presupuesto);
                }
                session()->forget($clave);
                return redirect()->route('presupuestos.show', $presupuesto)->with('ok', 'Cambios guardados correctamente.');
            }
        } else {
            $errores = Editor::procesarAccion($accion, $borrador, $request);
        }

        session([$clave => $borrador]);
        return Editor::volver(route('presupuestos.edit', $presupuesto), $accion, $errores, $request);
    }

    // POST /presupuestos/{presupuesto}/estado -> borrador, enviado, aceptado o rechazado
    public function cambiarEstado(Request $request, Presupuesto $presupuesto)
    {
        $request->validate(['estado' => ['required', Rule::in(array_keys(Presupuesto::ESTADOS))]]);

        // Si ya tiene pedido, se queda "aceptado": primero habría que borrar el pedido
        if ($presupuesto->tienePedido()) {
            return back()->withErrors("El presupuesto ya tiene el pedido {$presupuesto->pedido->numero}. Para cambiar su estado, borra antes el pedido.");
        }

        $presupuesto->update(['estado' => $request->input('estado')]);
        if ($presupuesto->estaCerrado()) {
            session()->forget('borrador_presupuesto_' . $presupuesto->id_presupuesto);   // ya no se puede editar
        }
        return redirect()->route('presupuestos.show', $presupuesto)->with('ok', "Estado cambiado a {$presupuesto->textoEstado()}.");
    }

    // POST /presupuestos/{presupuesto}/pedido -> crea el pedido (PED-xxxx) copiando el presupuesto
    public function enviarAPedido(Presupuesto $presupuesto)
    {
        $pedido = $presupuesto->enviarAPedido(auth()->id());
        if (!$pedido) {
            return back()->withErrors('No se ha podido crear el pedido: solo se pueden enviar a pedido los presupuestos aceptados que todavía no tienen uno.');
        }
        return redirect()->route('pedidos.show', $pedido)
            ->with('ok', "Pedido {$pedido->numero} creado a partir del presupuesto {$presupuesto->numero}.");
    }

    // GET /presupuestos/{presupuesto}/pdf[?descargar=1]
    public function pdf(Request $request, Presupuesto $presupuesto)
    {
        return Pdf::documento('presupuesto', $presupuesto, $request->has('descargar'));
    }

    // GET /presupuestos/{presupuesto}/borrar -> pide confirmación
    public function confirmarBorrado(Presupuesto $presupuesto)
    {
        return view('presupuestos.borrar', compact('presupuesto'));
    }

    // DELETE /presupuestos/{presupuesto}
    public function destroy(Presupuesto $presupuesto)
    {
        // Si se ha enviado a pedido no se borra (la BD tampoco lo dejaría: ON DELETE RESTRICT)
        if ($presupuesto->tienePedido()) {
            return redirect()->route('presupuestos.borrar', $presupuesto);
        }
        $presupuesto->delete();                     // sus líneas se borran solas (ON DELETE CASCADE)
        session()->forget('borrador_presupuesto_' . $presupuesto->id_presupuesto);
        return redirect()->route('presupuestos.index')->with('ok', "Presupuesto {$presupuesto->numero} borrado correctamente.");
    }

    // ---------------------------------------------------------------------------------------------

    // La vista del editor (común a presupuestos y pedidos: resources/views/documentos/editor.blade.php)
    private function editor(array $borrador, ?Presupuesto $presupuesto)
    {
        return view('documentos.editor', [
            'borrador' => $borrador,
            'totales' => Calculo::totales($borrador['lineas']),
            'clientes' => Cliente::orderBy('nombre')->get(),           // sugerencias de los buscadores
            'productos' => Producto::orderBy('codigo')->get(),
            'editor' => [
                'documento' => 'presupuesto',
                'numero' => $presupuesto?->numero,
                'accion' => $presupuesto ? route('presupuestos.update', $presupuesto) : route('presupuestos.store'),
                'urlVolver' => $presupuesto ? route('presupuestos.show', $presupuesto) : route('presupuestos.index'),
                'textoVolver' => $presupuesto ? 'Volver al presupuesto' : 'Volver a presupuestos',
                'conValidez' => true,
            ],
        ]);
    }

    private function noEditable(Presupuesto $presupuesto)
    {
        return redirect()->route('presupuestos.show', $presupuesto)
            ->withErrors("El presupuesto {$presupuesto->numero} está {$presupuesto->estado} y ya no se puede editar.");
    }
}

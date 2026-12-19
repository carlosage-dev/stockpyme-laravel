<?php

namespace App\Http\Controllers;

use App\Documentos\Editor;
use App\Models\Cliente;
use Illuminate\Http\Request;

// CLIENTES: listado con buscador, alta, edición, ficha y borrado. Los pueden usar todos los usuarios.
class ClienteController extends Controller
{
    // GET /clientes?buscar=perez&tipo=empresa
    public function index(Request $request)
    {
        $buscar = trim((string) $request->query('buscar', ''));
        $tipo = in_array($request->query('tipo'), ['empresa', 'particular']) ? $request->query('tipo') : '';

        // withCount('presupuestos') añade a cada cliente "presupuestos_count" (cuántos tiene)
        $consulta = Cliente::withCount('presupuestos')->buscar($buscar);
        if ($tipo != '') {
            $consulta->where('tipo', $tipo);    // el filtro de tipo solo si se ha elegido uno
        }
        $clientes = $consulta->orderBy('nombre')->get();

        // Pestañas: cuántos clientes de cada tipo coinciden con la búsqueda
        $totalesTipo = [
            'empresa' => Cliente::buscar($buscar)->where('tipo', 'empresa')->count(),
            'particular' => Cliente::buscar($buscar)->where('tipo', 'particular')->count(),
        ];

        return view('clientes.index', compact('clientes', 'buscar', 'tipo', 'totalesTipo'));
    }

    // GET /clientes/create
    public function create()
    {
        return view('clientes.formulario', ['cliente' => new Cliente(['tipo' => 'empresa'])]);
    }

    // POST /clientes
    public function store(Request $request)
    {
        $cliente = Cliente::create($this->validar($request, null));
        return redirect()->route('clientes.show', $cliente)->with('ok', 'Cliente dado de alta correctamente.');
    }

    // GET /clientes/{cliente} -> la ficha, con sus presupuestos y pedidos
    public function show(Cliente $cliente)
    {
        $presupuestos = $cliente->presupuestos()->with('pedido')->orderByDesc('anio')->orderByDesc('secuencia')->get();
        $pedidos = $cliente->pedidos()->with('presupuesto')->orderByDesc('anio')->orderByDesc('secuencia')->get();

        // Para las tarjetas del resumen
        $presupuestosAbiertos = 0;
        foreach ($presupuestos as $p) {
            if (!$p->estaCerrado()) {
                $presupuestosAbiertos++;
            }
        }
        $importePedidos = $pedidos->where('estado', '!=', 'cancelado')->sum('total');

        // Facturas y lo que todavía nos debe (las que no están cobradas)
        $facturas = $cliente->facturas()->with('pedido')->orderByDesc('anio')->orderByDesc('secuencia')->get();
        $pendienteCobro = $facturas->where('estado', 'pendiente')->sum('total');

        return view('clientes.show', compact('cliente', 'presupuestos', 'pedidos', 'presupuestosAbiertos', 'importePedidos',
                                             'facturas', 'pendienteCobro'));
    }

    // GET /clientes/{cliente}/edit
    public function edit(Cliente $cliente)
    {
        return view('clientes.formulario', compact('cliente'));
    }

    // PUT /clientes/{cliente}
    public function update(Request $request, Cliente $cliente)
    {
        $cliente->update($this->validar($request, $cliente));
        return redirect()->route('clientes.show', $cliente)->with('ok', 'Cliente modificado correctamente.');
    }

    // GET /clientes/{cliente}/borrar -> pide confirmación
    public function confirmarBorrado(Cliente $cliente)
    {
        $motivo = $cliente->tieneDocumentos()
            ? 'No se puede borrar porque tiene presupuestos, pedidos o facturas. Su ficha es donde se consultan.'
            : null;
        return view('clientes.borrar', compact('cliente', 'motivo'));
    }

    // DELETE /clientes/{cliente}
    public function destroy(Cliente $cliente)
    {
        // Si tiene documentos no se borra: su ficha es donde se consultan
        if ($cliente->tieneDocumentos()) {
            return redirect()->route('clientes.borrar', $cliente);
        }
        $cliente->delete();
        return redirect()->route('clientes.index')->with('ok', "Cliente {$cliente->nombre} borrado correctamente.");
    }

    // ---------------------------------------------------------------------------------------------

    // Valida el formulario. Las reglas son las mismas que usa el editor de documentos al registrar un cliente.
    private function validar(Request $request, ?Cliente $cliente): array
    {
        // Antes de validar se arregla el NIF: " 12.345.678-z " -> "12345678Z" (vacío -> null)
        $request->merge(['nif' => limpiarNif($request->input('nif')) ?: null]);
        return $request->validate(Editor::reglasCliente($cliente?->id_cliente));
    }
}

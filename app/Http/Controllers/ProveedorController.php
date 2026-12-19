<?php

namespace App\Http\Controllers;

use App\Models\Proveedor;
use App\Rules\NifValido;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

// PROVEEDORES: listado, alta, ficha, edición y borrado. Solo administradores (ver routes/web.php).
// Es un CRUD como el de clientes: Route::resource crea las 7 rutas y cada una llama a su método.
class ProveedorController extends Controller
{
    // GET /proveedores?buscar=centro
    public function index(Request $request)
    {
        $buscar = trim((string) $request->query('buscar', ''));

        // withCount añade a cada proveedor "productos_count" y "pedidos_count" (cuántos tiene)
        $proveedores = Proveedor::withCount(['productos', 'pedidos'])
            ->buscar($buscar)
            ->orderBy('nombre')
            ->get();

        return view('proveedores.index', compact('proveedores', 'buscar'));
    }

    // GET /proveedores/create
    public function create()
    {
        return view('proveedores.formulario', ['proveedor' => new Proveedor()]);
    }

    // POST /proveedores
    public function store(Request $request)
    {
        $proveedor = Proveedor::create($this->validar($request, null));
        return redirect()->route('proveedores.show', $proveedor)->with('ok', 'Proveedor dado de alta correctamente.');
    }

    // GET /proveedores/{proveedor} -> la ficha, con sus pedidos y sus productos
    public function show(Proveedor $proveedor)
    {
        $pedidos = $proveedor->pedidos()->orderByDesc('anio')->orderByDesc('secuencia')->get();
        $productos = $proveedor->productos()->orderBy('codigo')->get();

        // Para las tarjetas y el aviso de arriba
        $esperandoMercancia = 0;
        foreach ($pedidos as $ped) {
            if ($ped->esperandoMercancia()) {
                $esperandoMercancia++;
            }
        }
        $bajoMinimo = 0;
        foreach ($productos as $pro) {
            if ($pro->estaBajoMinimo()) {
                $bajoMinimo++;
            }
        }

        return view('proveedores.show', compact('proveedor', 'pedidos', 'productos', 'esperandoMercancia', 'bajoMinimo'));
    }

    // GET /proveedores/{proveedor}/edit
    public function edit(Proveedor $proveedor)
    {
        return view('proveedores.formulario', compact('proveedor'));
    }

    // PUT /proveedores/{proveedor}
    public function update(Request $request, Proveedor $proveedor)
    {
        $proveedor->update($this->validar($request, $proveedor));
        return redirect()->route('proveedores.show', $proveedor)->with('ok', 'Proveedor modificado correctamente.');
    }

    // GET /proveedores/{proveedor}/borrar -> pide confirmación
    public function confirmarBorrado(Proveedor $proveedor)
    {
        $motivo = null;
        if ($proveedor->tienePedidos()) {
            $motivo = 'No se puede borrar porque tiene pedidos. Su ficha es donde se consultan.';
        }
        $numProductos = $proveedor->productos()->count();
        return view('proveedores.borrar', compact('proveedor', 'motivo', 'numProductos'));
    }

    // DELETE /proveedores/{proveedor}
    public function destroy(Proveedor $proveedor)
    {
        if ($proveedor->tienePedidos()) {
            return redirect()->route('proveedores.borrar', $proveedor);
        }
        // Sus productos se quedan "sin proveedor habitual" (lo hace la BD: nullOnDelete)
        $proveedor->delete();
        return redirect()->route('proveedores.index')->with('ok', "Proveedor {$proveedor->nombre} borrado correctamente.");
    }

    // ---------------------------------------------------------------------------------------------

    // Valida el formulario. A un proveedor SIEMPRE se le pide el CIF (sale en los pedidos que le mandamos).
    private function validar(Request $request, ?Proveedor $proveedor): array
    {
        // Al editar, el CIF no debe chocar consigo mismo: ignore(su id)
        $idProveedor = null;
        if ($proveedor) {
            $idProveedor = $proveedor->id_proveedor;
        }

        // Antes de validar se arregla el CIF: " b-12.345.678 " -> "B12345678"
        $request->merge(['cif' => limpiarNif($request->input('cif'))]);

        return $request->validate([
            'nombre' => 'required|max:150',
            'cif' => ['required', 'max:15', new NifValido(),
                      Rule::unique('proveedores', 'cif')->ignore($idProveedor, 'id_proveedor')],
            'contacto' => 'nullable|max:100',
            'email' => 'nullable|email|max:150',
            'telefono' => ['nullable', 'regex:/^\+?[0-9 ]{9,19}$/'],
            'direccion' => 'nullable|max:255',
        ]);
    }
}

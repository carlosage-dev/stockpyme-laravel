<?php

namespace App\Http\Controllers;

use App\Models\Categoria;
use App\Models\Movimiento;
use App\Models\Producto;
use App\Models\Proveedor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

// PRODUCTOS: listado con buscador y categorías, alta, edición, borrado y fotos.
// Ver el listado y las fotos: todos. Crear, cambiar y borrar: solo administradores (ver routes/web.php).
class ProductoController extends Controller
{
    // GET /productos?buscar=led&categoria=2
    public function index(Request $request)
    {
        $buscar = trim((string) $request->query('buscar', ''));
        $categoria = $this->leerCategoria($request);

        $productos = Producto::with('categoria')
            ->buscar($buscar)
            ->deCategoria($categoria)
            ->orderBy('codigo')
            ->get();

        // Pestañas de categorías: cuántos productos de la búsqueda hay en cada una
        // cuantosPorCategoria = [id_categoria => cuántos], como en las pestañas de presupuestos
        $categorias = Categoria::orderBy('nombre')->get();
        $cuantosPorCategoria = Producto::buscar($buscar)->selectRaw('id_categoria, count(*) as cuantos')
            ->groupBy('id_categoria')->pluck('cuantos', 'id_categoria')->all();
        $totalProductos = Producto::buscar($buscar)->count();
        $totalSinCategoria = Producto::buscar($buscar)->whereNull('id_categoria')->count();

        // Aviso de arriba: los productos de la lista que están por debajo del mínimo
        $bajoMinimo = [];
        $codigosBajoMinimo = [];
        foreach ($productos as $p) {
            if ($p->estaBajoMinimo()) {
                $bajoMinimo[] = $p;
                $codigosBajoMinimo[] = $p->codigo;
            }
        }
        $bajoMinimoSinProveedor = Producto::bajoMinimo()->whereNull('id_proveedor')->count();

        // Botones "Pedir a ... (n)" del aviso: los proveedores con productos bajo mínimo (de todo el catálogo)
        // $proveedoresBajoMinimo = [id_proveedor => ['nombre' => 'Iluminación Global S.A.', 'productos' => 1], ...]
        $proveedoresBajoMinimo = [];
        foreach (Producto::bajoMinimo()->whereNotNull('id_proveedor')->with('proveedor')->get() as $p) {
            if (!isset($proveedoresBajoMinimo[$p->id_proveedor])) {
                $proveedoresBajoMinimo[$p->id_proveedor] = ['nombre' => $p->proveedor->nombre, 'productos' => 0];
            }
            $proveedoresBajoMinimo[$p->id_proveedor]['productos']++;
        }

        return view('productos.index', compact('productos', 'buscar', 'categoria', 'categorias', 'cuantosPorCategoria',
            'totalProductos', 'totalSinCategoria', 'bajoMinimo', 'codigosBajoMinimo', 'bajoMinimoSinProveedor', 'proveedoresBajoMinimo'));
    }

    // GET /productos/create
    public function create()
    {
        return $this->formulario(new Producto(['stock' => 0, 'stock_minimo' => 0]));
    }

    // POST /productos
    public function store(Request $request)
    {
        $datos = $this->validar($request, null);
        $stockInicial = (int) $datos['stock'];

        if ($request->hasFile('foto')) {
            // store() guarda el archivo con un nombre aleatorio en storage/app/private/fotos
            $datos['foto'] = $request->file('foto')->store('fotos');
        }

        // El producto se crea con stock 0 y el stock inicial entra como un movimiento,
        // así queda apuntado quién lo metió y cuándo. Las dos cosas a la vez (transacción).
        DB::transaction(function () use ($datos, $stockInicial) {
            $datos['stock'] = 0;
            $producto = Producto::create($datos);
            if ($stockInicial > 0) {
                Movimiento::registrar($producto->id_producto, 'entrada', $stockInicial, 'Stock inicial', auth()->id());
            }
        });

        return redirect()->route('productos.index')->with('ok', 'Producto dado de alta correctamente.');
    }

    // GET /productos/{producto}/edit
    public function edit(Producto $producto)
    {
        return $this->formulario($producto);
    }

    // PUT /productos/{producto}
    public function update(Request $request, Producto $producto)
    {
        $datos = $this->validar($request, $producto);
        unset($datos['stock']);                       // el stock solo cambia con movimientos
        $fotoAnterior = $producto->foto;

        if ($request->hasFile('foto')) {
            $datos['foto'] = $request->file('foto')->store('fotos');   // la nueva sustituye a la anterior
        } elseif ($request->boolean('quitar_foto')) {
            $datos['foto'] = null;
        }

        $producto->update($datos);

        // Si la foto ha cambiado (o se ha quitado), la anterior ya no sirve: se borra del disco
        if ($fotoAnterior && $producto->foto != $fotoAnterior) {
            Storage::delete($fotoAnterior);
        }

        return redirect()->route('productos.index')->with('ok', 'Producto modificado correctamente.');
    }

    // GET /productos/{producto}/borrar -> pide confirmación
    public function confirmarBorrado(Producto $producto)
    {
        $motivo = $producto->tieneHistorial()
            ? 'No se puede borrar porque tiene movimientos, presupuestos, pedidos o facturas. Así no se pierde el historial.'
            : null;

        return view('productos.borrar', compact('producto', 'motivo'));
    }

    // DELETE /productos/{producto}
    public function destroy(Producto $producto)
    {
        if ($producto->tieneHistorial()) {
            return redirect()->route('productos.borrar', $producto);
        }

        $producto->delete();
        if ($producto->foto) {
            Storage::delete($producto->foto);         // y su foto del disco, si tenía
        }

        return redirect()->route('productos.index')->with('ok', "Producto {$producto->codigo} borrado correctamente.");
    }

    // GET /productos/{producto}/foto
    // Las fotos están en storage/app/private (no se ven desde fuera): solo se ven por aquí, con sesión iniciada
    public function foto(Producto $producto)
    {
        if (!$producto->foto || !Storage::exists($producto->foto)) {
            abort(404);
        }
        return Storage::response($producto->foto);
    }

    // ---------------------------------------------------------------------------------------------

    // El formulario sirve para crear y para editar (como en Usuarios)
    private function formulario(Producto $producto)
    {
        return view('productos.formulario', [
            'producto' => $producto,
            'categorias' => Categoria::orderBy('nombre')->get(),
            'proveedores' => Proveedor::orderBy('nombre')->get(),
        ]);
    }

    // Valida el formulario. $producto = null al crear.
    private function validar(Request $request, ?Producto $producto): array
    {
        // Antes de validar, se arreglan los datos: código en mayúsculas y "38,50" -> "38.50"
        $request->merge([
            'codigo' => mb_strtoupper(trim((string) $request->input('codigo'))),
            'precio_compra' => str_replace(',', '.', trim((string) $request->input('precio_compra'))),
            'precio_venta' => str_replace(',', '.', trim((string) $request->input('precio_venta'))),
        ]);

        return $request->validate([
            // unique: no puede haber dos productos con el mismo código (al editar, no se compara consigo mismo)
            'codigo' => ['required', 'max:30', Rule::unique('productos', 'codigo')->ignore($producto?->id_producto, 'id_producto')],
            'nombre' => 'required|max:150',
            'id_categoria' => 'nullable|exists:categorias,id_categoria',
            'id_proveedor' => 'nullable|exists:proveedores,id_proveedor',
            'precio_compra' => 'required|numeric|min:0|max:99999999',
            'precio_venta' => 'required|numeric|min:0|max:99999999',
            'stock' => $producto ? 'nullable' : 'required|integer|min:0|max:1000000',
            'stock_minimo' => 'required|integer|min:0|max:1000000',
            // image + mimes miran el CONTENIDO del archivo, no solo su nombre. max en KB: 5120 = 5 MB
            'foto' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
        ]);
    }

    // Filtro de categoría de la URL: un id, "sin" o "" (todas)
    private function leerCategoria(Request $request): string
    {
        $categoria = (string) $request->query('categoria', '');
        return ($categoria == 'sin' || ctype_digit($categoria)) ? $categoria : '';
    }
}

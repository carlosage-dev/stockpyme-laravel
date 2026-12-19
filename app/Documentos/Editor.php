<?php

namespace App\Documentos;

use App\Models\Cliente;
use App\Models\PedidoCliente;
use App\Models\Presupuesto;
use App\Models\PedidoProveedor;
use App\Models\Producto;
use App\Models\Proveedor;
use App\Rules\NifValido;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

// =====================================================================
// EDITOR DE DOCUMENTOS (presupuestos, pedidos de cliente y pedidos a proveedor)
//
// Mientras se edita, el documento es un BORRADOR que vive en la SESIÓN:
//   session('borrador_presupuesto') = ['cliente_nombre' => ..., 'lineas' => [ [...], [...] ]]
// No se toca la base de datos hasta pulsar "Guardar".
//
// Todo el editor es UN SOLO formulario. Cada botón lleva su "accion" (name="accion" value="...")
// y el controlador hace siempre lo mismo:
//   1. recogerFormulario(): copia en el borrador todo lo escrito, pulse el botón que pulse
//   2. si es "guardar": validar() y guardar() en la BD; si no, procesarAccion() (añadir línea, subir...)
//   3. volver(): de vuelta al editor (con los errores, si los hay)
//
// Cada línea es un array:
//   ['tipo' => 'producto' | 'libre' | 'observacion',
//    'id_producto' => 3 | null, 'codigo' => 'CAB-001' | null, 'descripcion' => '...',
//    'cantidad' => '2', 'precio_unitario' => '55.00', 'descuento' => '0', 'iva' => '21']
//
// PEDIDOS A PROVEEDOR (compras): el borrador lleva 'compra' => true y cambian 3 cosas:
//   - en vez de cliente se elige un PROVEEDOR registrado (id_proveedor)
//   - solo hay líneas de producto (van al stock al recibirlas) y observaciones: no hay líneas libres
//   - el precio que se copia del producto es el de COMPRA
// =====================================================================
class Editor
{
    const IVA_GENERAL = 21;

    // Campos de "añadir" (cliente, producto, línea libre, observación): si hay un error,
    // se devuelven al formulario para no perder lo escrito (old('producto')...)
    const CAMPOS_ANADIR = ['buscar_cliente', 'buscar_proveedor', 'producto', 'cantidad_producto', 'libre_descripcion',
                           'libre_cantidad', 'libre_precio', 'observacion'];

    // Borrador vacío
    public static function nuevoBorrador(): array
    {
        return [
            'id_cliente' => null,             // null = cliente no registrado (se escriben sus datos)
            'cliente_tipo' => 'particular',   // solo se usa si al guardar se registra el cliente
            'cliente_nombre' => '',
            'cliente_nif' => '',
            'cliente_direccion' => '',
            'cliente_email' => '',
            'cliente_telefono' => '',
            'registrar_cliente' => false,
            'fecha' => today()->toDateString(),
            'validez_dias' => '30',
            'condiciones' => '',
            'lineas' => [],
        ];
    }

    // Borrador vacío de un pedido a proveedor: el de siempre + la marca 'compra' y los datos del proveedor
    public static function nuevoBorradorCompra(): array
    {
        $borrador = self::nuevoBorrador();
        $borrador['compra'] = true;
        $borrador['id_proveedor'] = null;
        $borrador['proveedor_nombre'] = '';
        $borrador['proveedor_cif'] = '';
        $borrador['proveedor_contacto'] = '';
        $borrador['proveedor_email'] = '';
        return $borrador;
    }

    // ¿Es el borrador de un pedido a proveedor? (los de presupuestos y pedidos no llevan la clave 'compra')
    public static function esCompra(array $borrador): bool
    {
        return isset($borrador['compra']) && $borrador['compra'] == true;
    }

    // Borrador con los datos de un documento ya guardado (para editarlo)
    public static function cargarBorrador(Presupuesto|PedidoCliente|PedidoProveedor $documento): array
    {
        if ($documento instanceof PedidoProveedor) {
            $borrador = self::nuevoBorradorCompra();
            self::copiarProveedor($borrador, $documento->proveedor);
        } else {
            $borrador = self::nuevoBorrador();
            $borrador['id_cliente'] = $documento->id_cliente;
            foreach (['cliente_nombre', 'cliente_nif', 'cliente_direccion', 'cliente_email', 'cliente_telefono'] as $campo) {
                $borrador[$campo] = (string) $documento->$campo;      // null -> ""
            }
        }
        $borrador['condiciones'] = (string) $documento->condiciones;
        $borrador['fecha'] = $documento->fecha->toDateString();
        if ($documento instanceof Presupuesto) {                       // solo los presupuestos tienen validez
            $borrador['validez_dias'] = (string) $documento->validez_dias;
        }

        foreach ($documento->lineas as $linea) {
            $esObservacion = ($linea->tipo == 'observacion');
            // La BD devuelve los decimales como "2.00": (float) quita los ceros que sobran -> "2"
            $borrador['lineas'][] = [
                'tipo' => $linea->tipo,
                'id_producto' => $linea->id_producto,
                'codigo' => $linea->codigo,
                'descripcion' => $linea->descripcion,
                'cantidad' => $esObservacion ? null : (string) (float) $linea->cantidad,
                'precio_unitario' => $esObservacion ? null : (string) (float) $linea->precio_unitario,
                'descuento' => (string) (float) $linea->descuento,
                'iva' => (string) (float) $linea->iva,
            ];
        }
        return $borrador;
    }

    // Copia en el borrador los datos de un cliente registrado (la "foto" del documento)
    public static function copiarCliente(array &$borrador, Cliente $cliente): void
    {
        $borrador['id_cliente'] = $cliente->id_cliente;
        $borrador['cliente_tipo'] = $cliente->tipo;
        $borrador['cliente_nombre'] = $cliente->nombre;
        $borrador['cliente_nif'] = (string) $cliente->nif;
        $borrador['cliente_direccion'] = (string) $cliente->direccion;
        $borrador['cliente_email'] = (string) $cliente->email;
        $borrador['cliente_telefono'] = (string) $cliente->telefono;
        $borrador['registrar_cliente'] = false;
    }

    // Copia en el borrador los datos del proveedor (solo para enseñarlos: el pedido guarda su id)
    public static function copiarProveedor(array &$borrador, Proveedor $proveedor): void
    {
        $borrador['id_proveedor'] = $proveedor->id_proveedor;
        $borrador['proveedor_nombre'] = $proveedor->nombre;
        $borrador['proveedor_cif'] = $proveedor->cif;
        $borrador['proveedor_contacto'] = (string) $proveedor->contacto;
        $borrador['proveedor_email'] = (string) $proveedor->email;
    }

    // ¿Hay algo escrito en el borrador? (para avisar de que hay un documento a medias)
    public static function tieneDatos(?array $borrador): bool
    {
        if ($borrador == null) {
            return false;
        }
        if (self::esCompra($borrador)) {
            return count($borrador['lineas']) > 0 || $borrador['id_proveedor'] != null;
        }
        return count($borrador['lineas']) > 0 || $borrador['cliente_nombre'] != '';
    }

    // 1. COPIA EN EL BORRADOR TODO LO ESCRITO en el formulario (cabecera y líneas)
    public static function recogerFormulario(array &$borrador, Request $request): void
    {
        // Los datos del cliente solo se escriben a mano si NO es un cliente registrado
        // (en un pedido a proveedor no hay cliente: el proveedor se elige con su botón)
        if (!self::esCompra($borrador) && $borrador['id_cliente'] == null) {
            $borrador['cliente_tipo'] = $request->input('cliente_tipo') == 'empresa' ? 'empresa' : 'particular';
            $borrador['cliente_nombre'] = trim((string) $request->input('cliente_nombre'));
            $borrador['cliente_nif'] = limpiarNif($request->input('cliente_nif'));
            $borrador['cliente_direccion'] = trim((string) $request->input('cliente_direccion'));
            $borrador['cliente_email'] = trim((string) $request->input('cliente_email'));
            $borrador['cliente_telefono'] = trim((string) $request->input('cliente_telefono'));
            $borrador['registrar_cliente'] = $request->boolean('registrar_cliente');
        }

        $borrador['fecha'] = trim((string) $request->input('fecha', $borrador['fecha']));
        $borrador['validez_dias'] = trim((string) $request->input('validez_dias', $borrador['validez_dias']));
        $borrador['condiciones'] = trim((string) $request->input('condiciones', $borrador['condiciones']));

        // Las líneas llegan como arrays: name="cantidad[2]" -> $request->input('cantidad.2')
        foreach ($borrador['lineas'] as $i => $linea) {
            $borrador['lineas'][$i]['descripcion'] = trim((string) $request->input("descripcion.$i", $linea['descripcion']));
            if ($linea['tipo'] != 'observacion') {
                $borrador['lineas'][$i]['cantidad'] = self::numero($request->input("cantidad.$i", $linea['cantidad']));
                $borrador['lineas'][$i]['precio_unitario'] = self::numero($request->input("precio.$i", $linea['precio_unitario']));
                $borrador['lineas'][$i]['descuento'] = self::numero($request->input("descuento.$i", $linea['descuento']));
            }
        }
    }

    // 2b. EJECUTA EL BOTÓN PULSADO. Devuelve los errores (vacío si ha ido bien).
    public static function procesarAccion(string $accion, array &$borrador, Request $request): array
    {
        // INTRO: si se pulsa Enter en un campo, adivinamos qué se quería hacer
        if ($accion == 'intro') {
            if ($request->filled('producto')) {
                $accion = 'anadir_producto';
            } elseif ($request->filled('observacion')) {
                $accion = 'anadir_observacion';
            } elseif ($request->filled('buscar_cliente')) {
                $accion = 'elegir_cliente';
            } elseif ($request->filled('buscar_proveedor')) {
                $accion = 'elegir_proveedor';
            }
        }

        // Botones de cada línea: "subir-2", "bajar-2", "quitar-2" (el número es la posición)
        $partes = explode('-', $accion);
        $posicion = (count($partes) == 2 && ctype_digit($partes[1])) ? (int) $partes[1] : -1;
        $lineas = &$borrador['lineas'];

        if ($accion == 'elegir_cliente') {
            // La sugerencia es "#3 | Nombre (NIF)": nos quedamos con el número que va detrás de #
            $id = ltrim(codigoDeSugerencia($request->input('buscar_cliente')), '#');
            $cliente = ctype_digit($id) ? Cliente::find($id) : null;
            if (!$cliente) {
                return ['Elige un cliente de la lista de sugerencias (escribe parte de su nombre o NIF).'];
            }
            self::copiarCliente($borrador, $cliente);

        } elseif ($accion == 'cambiar_cliente') {
            // Vuelve a "cliente no registrado" con los campos vacíos
            $vacio = self::nuevoBorrador();
            foreach (['id_cliente', 'cliente_nombre', 'cliente_nif', 'cliente_direccion', 'cliente_email', 'cliente_telefono'] as $campo) {
                $borrador[$campo] = $vacio[$campo];
            }

        } elseif ($accion == 'elegir_proveedor') {
            // Igual que con el cliente: la sugerencia es "#2 | Nombre (CIF)"
            $id = ltrim(codigoDeSugerencia($request->input('buscar_proveedor')), '#');
            $proveedor = null;
            if (ctype_digit($id)) {
                $proveedor = Proveedor::find($id);
            }
            if (!$proveedor) {
                return ['Elige un proveedor de la lista de sugerencias (escribe parte de su nombre o CIF).'];
            }
            self::copiarProveedor($borrador, $proveedor);

        } elseif ($accion == 'cambiar_proveedor') {
            $vacio = self::nuevoBorradorCompra();
            foreach (['id_proveedor', 'proveedor_nombre', 'proveedor_cif', 'proveedor_contacto', 'proveedor_email'] as $campo) {
                $borrador[$campo] = $vacio[$campo];
            }

        } elseif ($accion == 'anadir_producto') {
            $codigo = codigoDeSugerencia($request->input('producto'));
            $cantidad = trim((string) $request->input('cantidad_producto', '1'));
            $producto = Producto::where('codigo', $codigo)->first();
            if (!$producto) {
                return ["No encuentro el producto \"$codigo\". Escribe parte del código o del nombre y elígelo de la lista."];
            }
            if (!ctype_digit($cantidad) || $cantidad == 0) {
                return ['La cantidad del producto debe ser un número entero mayor que 0.'];
            }
            // Al cliente le vendemos (precio de venta); al proveedor le compramos (precio de compra)
            $precio = $producto->precio_venta;
            if (self::esCompra($borrador)) {
                $precio = $producto->precio_compra;
            }
            $lineas[] = self::linea('producto', $producto->nombre, $cantidad, (string) $precio,
                                    $producto->id_producto, $producto->codigo);

        } elseif ($accion == 'anadir_libre' && self::esCompra($borrador)) {
            return ['Los pedidos a proveedor solo llevan productos y observaciones.'];

        } elseif ($accion == 'anadir_libre') {
            $descripcion = trim((string) $request->input('libre_descripcion'));
            if ($descripcion == '') {
                return ['Escribe el concepto de la línea libre (ej: Mano de obra).'];
            }
            $cantidad = self::numero($request->input('libre_cantidad'));
            $precio = self::numero($request->input('libre_precio'));
            $lineas[] = self::linea('libre', $descripcion, $cantidad == '' ? '1' : $cantidad, $precio == '' ? '0' : $precio);

        } elseif ($accion == 'anadir_observacion') {
            $texto = trim((string) $request->input('observacion'));
            if ($texto == '') {
                return ['Escribe el texto de la observación.'];
            }
            $lineas[] = self::linea('observacion', $texto, null, null);

        } elseif ($partes[0] == 'subir' && $posicion > 0) {
            self::intercambiar($lineas, $posicion, $posicion - 1);

        } elseif ($partes[0] == 'bajar' && $posicion >= 0) {
            self::intercambiar($lineas, $posicion, $posicion + 1);

        } elseif ($partes[0] == 'quitar' && isset($lineas[$posicion])) {
            unset($lineas[$posicion]);
            $lineas = array_values($lineas);      // renumera las posiciones (0, 1, 2...) para que no queden huecos
        }
        // "actualizar" (Recalcular) no hace nada más: lo escrito ya se ha copiado en recogerFormulario()

        return [];
    }

    // 2a. COMPRUEBA EL BORRADOR ANTES DE GUARDARLO. Devuelve la lista de errores.
    //   $conValidez: true en presupuestos, false en pedidos (no tienen validez)
    public static function validar(array $borrador, bool $conValidez): array
    {
        $errores = [];

        // PROVEEDOR (pedidos a proveedor) o CLIENTE (presupuestos y pedidos)
        if (self::esCompra($borrador)) {
            if ($borrador['id_proveedor'] == null || !Proveedor::find($borrador['id_proveedor'])) {
                $errores[] = 'Elige el proveedor al que le haces el pedido.';
            }
        } elseif ($borrador['cliente_nombre'] == '') {
            $errores[] = 'Elige un cliente registrado o escribe al menos el nombre del cliente.';
        } elseif ($borrador['id_cliente'] == null) {
            if ($borrador['registrar_cliente']) {
                // Se va a dar de alta: las mismas reglas que en el apartado Clientes
                $datos = [];
                foreach (['nombre', 'tipo', 'nif', 'email', 'telefono', 'direccion'] as $campo) {
                    $datos[$campo] = $borrador['cliente_' . $campo];
                }
                foreach (Validator::make($datos, self::reglasCliente())->errors()->all() as $error) {
                    $errores[] = 'Cliente: ' . $error;
                }
            } else {
                if ($borrador['cliente_nif'] != '' && !NifValido::comprobar($borrador['cliente_nif'])) {
                    $errores[] = 'El NIF/CIF del cliente no es válido.';
                }
                if ($borrador['cliente_email'] != '' && !filter_var($borrador['cliente_email'], FILTER_VALIDATE_EMAIL)) {
                    $errores[] = 'El email del cliente no tiene un formato válido.';
                }
            }
        }

        // DATOS DEL DOCUMENTO
        if (Validator::make(['fecha' => $borrador['fecha']], ['fecha' => 'required|date_format:Y-m-d'])->fails()) {
            $errores[] = 'La fecha no es válida.';
        }
        $validez = $borrador['validez_dias'];
        if ($conValidez && (!ctype_digit($validez) || $validez < 1 || $validez > 365)) {
            $errores[] = 'La validez debe ser un número de días entre 1 y 365.';
        }

        // LÍNEAS
        $lineasConImporte = 0;
        foreach ($borrador['lineas'] as $i => $linea) {
            $num = 'Línea ' . ($i + 1) . ': ';

            if ($linea['descripcion'] == '') {
                $errores[] = $num . 'la descripción no puede estar vacía.';
            } elseif (mb_strlen($linea['descripcion']) > 255) {
                $errores[] = $num . 'la descripción no puede tener más de 255 caracteres.';
            }
            if ($linea['tipo'] == 'observacion') {
                continue;                         // las observaciones solo llevan texto
            }
            if ($linea['tipo'] == 'libre' && self::esCompra($borrador)) {
                $errores[] = $num . 'los pedidos a proveedor solo llevan productos y observaciones.';
            }
            $lineasConImporte++;

            // Los productos van en unidades enteras (luego salen del stock); las líneas libres admiten decimales (2,5 h)
            if ($linea['tipo'] == 'producto' && (!ctype_digit($linea['cantidad']) || $linea['cantidad'] == 0)) {
                $errores[] = $num . 'la cantidad de un producto debe ser un número entero mayor que 0.';
            } elseif (!is_numeric($linea['cantidad']) || $linea['cantidad'] <= 0 || $linea['cantidad'] > 99999999) {
                $errores[] = $num . 'la cantidad debe ser un número mayor que 0.';
            }
            if (!is_numeric($linea['precio_unitario']) || $linea['precio_unitario'] < 0 || $linea['precio_unitario'] > 99999999) {
                $errores[] = $num . 'el precio debe ser un número mayor o igual que 0.';
            }
            if (!is_numeric($linea['descuento']) || $linea['descuento'] < 0 || $linea['descuento'] > 100) {
                $errores[] = $num . 'el descuento debe ser un número entre 0 y 100.';
            }
        }
        if ($lineasConImporte == 0 && self::esCompra($borrador)) {
            $errores[] = 'Añade al menos un producto.';
        } elseif ($lineasConImporte == 0) {
            $errores[] = 'Añade al menos un producto o una línea libre.';
        }

        return $errores;
    }

    // Reglas de un cliente. Las usan el apartado Clientes y el editor (al registrar un cliente nuevo).
    //   $idCliente: al editar, para que el NIF no choque consigo mismo
    public static function reglasCliente(?int $idCliente = null): array
    {
        return [
            'nombre' => 'required|max:150',
            'tipo' => 'required|in:empresa,particular',
            // A una empresa siempre se le pide el NIF/CIF; a un particular, no
            'nif' => ['nullable', 'required_if:tipo,empresa', 'max:15', new NifValido(),
                      Rule::unique('clientes', 'nif')->ignore($idCliente, 'id_cliente')],
            'email' => 'nullable|email|max:150',
            // Teléfono: números, espacios y el + del prefijo (ej: +34 600 000 000)
            'telefono' => ['nullable', 'regex:/^\+?[0-9 ]{9,19}$/'],
            'direccion' => 'nullable|max:255',
        ];
    }

    // 2a. GUARDA EL BORRADOR EN LA BD, todo en una TRANSACCIÓN:
    //   1. (si se ha marcado la casilla) da de alta al cliente (en un pedido a proveedor: solo se guarda su id)
    //   2. pone el número al documento nuevo (PTTO-0003/2026)
    //   3. guarda la cabecera
    //   4. borra las líneas y las vuelve a crear en el orden nuevo
    //      (más sencillo que averiguar cuáles se han cambiado, movido o quitado)
    // Devuelve false si el documento ya no se puede editar (alguien lo ha cambiado mientras tanto).
    public static function guardar(Presupuesto|PedidoCliente|PedidoProveedor $documento, array $borrador): bool
    {
        return DB::transaction(function () use ($documento, $borrador) {
            if ($documento->exists) {
                // Se comprueba otra vez, con el documento bloqueado, que se puede editar
                $enLaBd = $documento::lockForUpdate()->find($documento->getKey());
                if (!$enLaBd || !$enLaBd->sePuedeEditar()) {
                    return false;
                }
            } else {
                $anio = (int) substr($borrador['fecha'], 0, 4);
                [$documento->secuencia, $documento->numero] = $documento::siguienteNumero($anio);
                $documento->anio = $anio;
            }

            if ($documento instanceof PedidoProveedor) {
                $documento->fill([
                    'fecha' => $borrador['fecha'],
                    'id_proveedor' => $borrador['id_proveedor'],
                    'condiciones' => $borrador['condiciones'] ?: null,
                    'total' => Calculo::totales($borrador['lineas'])['total'],
                ]);
                $documento->save();
                self::guardarLineas($documento, $borrador);
                return true;
            }

            $idCliente = $borrador['id_cliente'];
            if ($idCliente == null && $borrador['registrar_cliente']) {
                $cliente = Cliente::create([
                    'nombre' => $borrador['cliente_nombre'],
                    'tipo' => $borrador['cliente_tipo'],
                    'nif' => $borrador['cliente_nif'] ?: null,          // ?: -> si está vacío, null
                    'email' => $borrador['cliente_email'] ?: null,
                    'telefono' => $borrador['cliente_telefono'] ?: null,
                    'direccion' => $borrador['cliente_direccion'] ?: null,
                ]);
                $idCliente = $cliente->id_cliente;
            }

            $documento->fill([
                'fecha' => $borrador['fecha'],
                'id_cliente' => $idCliente,
                'cliente_nombre' => $borrador['cliente_nombre'],
                'cliente_nif' => $borrador['cliente_nif'] ?: null,
                'cliente_direccion' => $borrador['cliente_direccion'] ?: null,
                'cliente_email' => $borrador['cliente_email'] ?: null,
                'cliente_telefono' => $borrador['cliente_telefono'] ?: null,
                'condiciones' => $borrador['condiciones'] ?: null,
                'total' => Calculo::totales($borrador['lineas'])['total'],
            ]);
            if ($documento instanceof Presupuesto) {
                $documento->validez_dias = (int) $borrador['validez_dias'];
            }
            $documento->save();
            self::guardarLineas($documento, $borrador);
            return true;
        });
    }

    // Borra las líneas del documento y las vuelve a crear en el orden del borrador
    private static function guardarLineas(Presupuesto|PedidoCliente|PedidoProveedor $documento, array $borrador): void
    {
        $documento->lineas()->delete();
        foreach ($borrador['lineas'] as $i => $linea) {
            $esObservacion = ($linea['tipo'] == 'observacion');
            $documento->lineas()->create([
                'orden' => $i + 1,
                'tipo' => $linea['tipo'],
                'id_producto' => $linea['id_producto'],
                'codigo' => $linea['codigo'],
                'descripcion' => $linea['descripcion'],
                'cantidad' => $esObservacion ? null : $linea['cantidad'],
                'precio_unitario' => $esObservacion ? null : $linea['precio_unitario'],
                'descuento' => $esObservacion ? 0 : $linea['descuento'],
                'iva' => $linea['iva'],
            ]);
        }
    }

    // 3. VUELTA AL EDITOR después de pulsar un botón.
    // Siempre se redirige (patrón PRG): así F5 no repite la acción ni añade otra vez la misma línea.
    //   - Con errores: arriba, con los errores y lo que se había escrito en los campos de "añadir".
    //   - Sin errores: el #ancla baja directamente a la parte en la que estabas.
    public static function volver(string $url, string $accion, array $errores, Request $request)
    {
        if (count($errores) > 0) {
            return redirect($url)->withErrors($errores)->withInput($request->only(self::CAMPOS_ANADIR));
        }
        $ancla = '#lineas';
        if (in_array($accion, ['elegir_cliente', 'cambiar_cliente'])) {
            $ancla = '#cliente';
        } elseif (in_array($accion, ['elegir_proveedor', 'cambiar_proveedor'])) {
            $ancla = '#proveedor';
        }
        return redirect($url . $ancla);
    }

    // ---------------------------------------------------------------------------------------------

    // Una línea nueva del borrador
    private static function linea(string $tipo, string $descripcion, ?string $cantidad, ?string $precio,
                                  ?int $idProducto = null, ?string $codigo = null): array
    {
        return [
            'tipo' => $tipo,
            'id_producto' => $idProducto,
            'codigo' => $codigo,
            'descripcion' => $descripcion,
            'cantidad' => $cantidad,
            'precio_unitario' => $precio,
            'descuento' => '0',
            'iva' => (string) self::IVA_GENERAL,
        ];
    }

    // "12,5" -> "12.5" (se acepta coma o punto decimal)
    private static function numero($texto): string
    {
        return str_replace(',', '.', trim((string) $texto));
    }

    // Intercambia dos líneas de sitio (para subir y bajar)
    private static function intercambiar(array &$lineas, int $a, int $b): void
    {
        if (isset($lineas[$a]) && isset($lineas[$b])) {
            [$lineas[$a], $lineas[$b]] = [$lineas[$b], $lineas[$a]];
        }
    }
}

<?php

namespace App\Excel;

use App\Models\Categoria;
use App\Models\Importacion;
use App\Models\Movimiento;
use App\Models\Producto;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;

/*
 * IMPORTADOR DE PRODUCTOS DESDE EXCEL
 * Se encarga de ENCONTRAR los datos dentro de un Excel desordenado
 * (qué hojas tiene, en qué fila está la cabecera y qué columna es cada dato),
 * de VALIDAR cada fila y de GUARDAR las correctas.
 * Los valores sucios ("38,50 €", " cab-003 ") los arregla LimpiadorDatos.
 */
class Importador
{
    // Los datos de un producto que se pueden importar (clave => texto para el usuario)
    const CAMPOS = [
        'codigo'        => 'Código',
        'nombre'        => 'Nombre',
        'categoria'     => 'Categoría',
        'precio_compra' => 'Precio compra',
        'precio_venta'  => 'Precio venta',
        'stock'         => 'Stock',
        'stock_minimo'  => 'Stock mínimo',
    ];

    // Palabras con las que suele aparecer cada dato en la cabecera de un Excel
    // (escritas ya "normalizadas": en minúsculas, sin tildes y sin puntos)
    const SINONIMOS = [
        'codigo'        => ['codigo', 'cod', 'ref', 'referencia', 'sku'],
        'nombre'        => ['nombre', 'descripcion', 'articulo', 'producto', 'nombre articulo'],
        'categoria'     => ['categoria', 'familia', 'tipo', 'seccion'],
        'precio_compra' => ['precio compra', 'p coste', 'coste', 'precio coste', 'compra'],
        'precio_venta'  => ['precio venta', 'pvp', 'precio', 'venta'],
        'stock'         => ['stock', 'unidades', 'existencias', 'cantidad', 'uds'],
        'stock_minimo'  => ['stock min', 'stock minimo', 'minimo', 'min'],
    ];

    // ===================== 1. LEER EL ARCHIVO =====================

    // Nombres de las hojas del Excel
    public static function leerHojas(string $ruta): array
    {
        return IOFactory::load($ruta)->getSheetNames();
    }

    // Posición de la hoja con más filas (normalmente la de los datos)
    public static function hojaConMasDatos(string $ruta): int
    {
        $mejor = 0;
        $maxFilas = 0;
        foreach (IOFactory::load($ruta)->getAllSheets() as $i => $hoja) {
            if ($hoja->getHighestDataRow() > $maxFilas) {
                $maxFilas = $hoja->getHighestDataRow();
                $mejor = $i;
            }
        }
        return $mejor;
    }

    // Todas las filas de una hoja como un array de arrays
    public static function leerFilas(string $ruta, int $indiceHoja): array
    {
        $hoja = IOFactory::load($ruta)->getSheet($indiceHoja);
        return $hoja->toArray(null, true, false, false);
    }

    // ===================== 2. ENCONTRAR LA CABECERA Y LAS COLUMNAS =====================

    // La fila de cabecera es la primera con al menos 3 celdas con texto.
    // Devuelve su posición en el array (0 = primera fila)
    public static function detectarCabecera(array $filas): int
    {
        foreach ($filas as $i => $fila) {
            $celdasConTexto = 0;
            foreach ($fila as $celda) {
                if (LimpiadorDatos::limpiarTexto($celda) != '') {
                    $celdasConTexto++;
                }
            }
            if ($celdasConTexto >= 3) {
                return $i;
            }
        }
        return 0;
    }

    // Pasa un título a minúsculas, sin tildes ni puntos: "P. Coste" -> "p coste"
    public static function normalizar($texto): string
    {
        $texto = mb_strtolower(LimpiadorDatos::limpiarTexto($texto));
        $texto = str_replace(['á', 'é', 'í', 'ó', 'ú', 'ü', '.', ':'], ['a', 'e', 'i', 'o', 'u', 'u', '', ''], $texto);
        return trim(preg_replace('/\s+/', ' ', $texto));
    }

    // Adivina qué columna es cada dato comparando la cabecera con los sinónimos.
    // Devuelve un mapa: ['codigo' => 0, 'nombre' => 1, ...]
    public static function adivinarMapa(array $cabecera): array
    {
        $mapa = [];

        // Vuelta 1: coincidencia EXACTA ("pvp" == "pvp")
        foreach ($cabecera as $indice => $titulo) {
            $titulo = self::normalizar($titulo);
            foreach (self::SINONIMOS as $campo => $palabras) {
                if (!isset($mapa[$campo]) && in_array($titulo, $palabras)) {
                    $mapa[$campo] = $indice;
                    break;
                }
            }
        }

        // Vuelta 2: el título CONTIENE un sinónimo ("nombre del articulo" contiene "nombre")
        foreach ($cabecera as $indice => $titulo) {
            $titulo = self::normalizar($titulo);
            if ($titulo == '' || in_array($indice, $mapa)) {
                continue;                       // vacía o ya asignada en la vuelta 1
            }
            foreach (self::SINONIMOS as $campo => $palabras) {
                if (isset($mapa[$campo])) {
                    continue;
                }
                foreach ($palabras as $palabra) {
                    if (str_contains($titulo, $palabra)) {
                        $mapa[$campo] = $indice;
                        break 2;                // sale de los dos foreach: pasa a la siguiente columna
                    }
                }
            }
        }
        return $mapa;
    }

    // Convierte lo que elige el usuario en los desplegables en un mapa y comprueba que tiene sentido.
    // $columnas = [0 => 'codigo', 1 => '', 2 => 'nombre'...]  ->  ['codigo' => 0, 'nombre' => 2]
    // Devuelve [mapa, errores]
    public static function columnasAMapa(array $columnas): array
    {
        $mapa = [];
        $errores = [];
        foreach ($columnas as $indice => $campo) {
            if ($campo == '') {
                continue;                       // columna ignorada
            }
            if (!array_key_exists($campo, self::CAMPOS)) {
                $errores[] = 'Campo no válido';
                continue;
            }
            if (isset($mapa[$campo])) {
                $errores[] = 'Has elegido "' . self::CAMPOS[$campo] . '" en dos columnas';
                continue;
            }
            $mapa[$campo] = (int) $indice;
        }
        if (!isset($mapa['codigo'])) {
            $errores[] = 'Tienes que indicar qué columna es el Código: es lo que identifica cada producto';
        }
        return [$mapa, $errores];
    }

    // ===================== 3. CREAR Y VALIDAR LOS REGISTROS =====================

    // Convierte las filas del Excel en "registros" (todavía sin validar).
    // Cada registro guarda su número de fila en el Excel y los valores originales
    // de las columnas elegidas: ['fila' => 5, 'raw' => ['codigo' => ' cab-003 ', ...]]
    public static function crearRegistros(array $filas, int $filaCabecera, array $mapa): array
    {
        $registros = [];
        for ($i = $filaCabecera + 1; $i < count($filas); $i++) {
            if (LimpiadorDatos::esFilaVacia($filas[$i])) {
                continue;                       // las filas vacías se saltan sin dar error
            }
            $raw = [];
            foreach ($mapa as $campo => $indice) {
                $raw[$campo] = LimpiadorDatos::limpiarTexto($filas[$i][$indice] ?? '');
            }
            $registros[] = ['fila' => $i + 1, 'raw' => $raw];
        }
        return $registros;
    }

    // Limpia y valida todos los registros. A cada uno le añade:
    //   'limpio'  => los valores ya limpios (solo los que son correctos)
    //   'existe'  => true si el código ya está en la BD (se actualizará)
    //   'errores' => la lista de problemas de esa fila (vacía si está bien)
    //   'avisos'  => cosas sospechosas que no impiden importar
    //   'cambios' => si ya existe, los valores que cambiarán: ['precio_venta' => [36.0, 39.5]]
    public static function validarRegistros(array $registros): array
    {
        // Los productos que ya existen, de una vez (no una consulta por fila): ['CAB-001' => Producto, ...]
        $codigos = [];
        foreach ($registros as $reg) {
            $codigos[] = LimpiadorDatos::limpiarCodigo($reg['raw']['codigo'] ?? '');
        }
        $existentes = Producto::with('categoria')->whereIn('codigo', $codigos)->get()->keyBy('codigo');

        $codigosVistos = [];                    // código => fila donde apareció por primera vez
        foreach ($registros as $n => $reg) {
            $raw = $reg['raw'];
            $limpio = [];
            $errores = [];
            $producto = null;

            // CÓDIGO: obligatorio y sin repetir dentro del archivo
            $codigo = LimpiadorDatos::limpiarCodigo($raw['codigo'] ?? '');
            $limpio['codigo'] = $codigo;
            if ($codigo == '') {
                $errores[] = 'Falta el código';
            } elseif (mb_strlen($codigo) > 30) {
                $errores[] = 'El código no puede tener más de 30 caracteres';
            } elseif (isset($codigosVistos[$codigo])) {
                $errores[] = 'Código repetido: ya aparece en la fila ' . $codigosVistos[$codigo];
            } else {
                $codigosVistos[$codigo] = $reg['fila'];
                $producto = $existentes[$codigo] ?? null;
            }
            $existe = ($producto !== null);

            // NOMBRE: obligatorio solo si el producto es nuevo
            $nombre = LimpiadorDatos::limpiarTexto($raw['nombre'] ?? '');
            if ($nombre != '') {
                $limpio['nombre'] = mb_substr($nombre, 0, 150);
            } elseif (!$existe) {
                $errores[] = 'Falta el nombre (es un producto nuevo)';
            }

            // CATEGORÍA: opcional
            $categoria = LimpiadorDatos::limpiarCategoria($raw['categoria'] ?? '');
            if ($categoria != '') {
                $limpio['categoria'] = mb_substr($categoria, 0, 80);
            }

            // PRECIOS: si vienen, tienen que ser válidos
            foreach (['precio_compra', 'precio_venta'] as $campo) {
                $valor = $raw[$campo] ?? '';
                if ($valor != '') {
                    $precio = LimpiadorDatos::limpiarPrecio($valor);
                    if ($precio === null || $precio > 99999999) {
                        $errores[] = self::CAMPOS[$campo] . ' no válido: "' . $valor . '"';
                    } else {
                        $limpio[$campo] = $precio;
                    }
                }
            }
            // Un producto nuevo necesita precio de venta
            if (!$existe && ($raw['precio_venta'] ?? '') == '') {
                $errores[] = 'Falta el precio de venta (es un producto nuevo)';
            }

            // STOCK Y STOCK MÍNIMO: si vienen, enteros de 0 en adelante
            foreach (['stock', 'stock_minimo'] as $campo) {
                $valor = $raw[$campo] ?? '';
                if ($valor != '') {
                    $entero = LimpiadorDatos::limpiarEntero($valor);
                    if ($entero === null || $entero > 1000000) {
                        $errores[] = self::CAMPOS[$campo] . ' no válido: "' . $valor . '" (tiene que ser un número entero, 0 o mayor)';
                    } else {
                        $limpio[$campo] = $entero;
                    }
                }
            }

            // AVISOS: cosas raras que NO impiden importar, pero conviene revisar
            $avisos = [];
            if (isset($limpio['precio_compra'], $limpio['precio_venta']) && $limpio['precio_venta'] < $limpio['precio_compra']) {
                $avisos[] = 'Se vende por debajo del precio de compra (pérdida de '
                          . euros($limpio['precio_compra'] - $limpio['precio_venta']) . ' por unidad)';
            }

            // CAMBIOS: si el producto ya existe, qué valores van a cambiar (antes => después)
            $cambios = ($existe && count($errores) == 0) ? self::calcularCambios($producto, $limpio) : [];

            $registros[$n]['limpio'] = $limpio;
            $registros[$n]['existe'] = $existe;
            $registros[$n]['cambios'] = $cambios;
            $registros[$n]['errores'] = $errores;
            $registros[$n]['avisos'] = $avisos;
        }
        return $registros;
    }

    // Compara el producto de la BD con los datos limpios del Excel.
    // Devuelve solo lo que cambia: ['precio_venta' => [36.0, 39.5], 'stock' => [12, 15]]
    private static function calcularCambios(Producto $producto, array $limpio): array
    {
        $cambios = [];
        if (isset($limpio['nombre']) && $limpio['nombre'] != $producto->nombre) {
            $cambios['nombre'] = [$producto->nombre, $limpio['nombre']];
        }
        // La categoría se compara sin tildes ni mayúsculas: "ILUMINACION" es la misma que "Iluminación"
        $categoriaActual = $producto->categoria?->nombre ?? '';
        if (isset($limpio['categoria']) && self::normalizar($limpio['categoria']) != self::normalizar($categoriaActual)) {
            $cambios['categoria'] = [$categoriaActual, $limpio['categoria']];
        }
        foreach (['precio_compra', 'precio_venta'] as $campo) {
            if (isset($limpio[$campo]) && round($limpio[$campo], 2) != round((float) $producto->$campo, 2)) {
                $cambios[$campo] = [(float) $producto->$campo, $limpio[$campo]];
            }
        }
        foreach (['stock', 'stock_minimo'] as $campo) {
            if (isset($limpio[$campo]) && $limpio[$campo] != (int) $producto->$campo) {
                $cambios[$campo] = [(int) $producto->$campo, $limpio[$campo]];
            }
        }
        return $cambios;
    }

    // Da formato a un valor para enseñarlo: los precios con € y coma decimal
    public static function formatearValor(string $campo, $valor): string
    {
        if ($valor === null || $valor === '') {
            return '(vacío)';
        }
        if ($campo == 'precio_compra' || $campo == 'precio_venta') {
            return euros($valor);
        }
        return (string) $valor;
    }

    // ===================== 4. GUARDAR =====================

    // Guarda las filas correctas: crea los productos nuevos y actualiza los que ya existen.
    // Todo en una TRANSACCIÓN: si algo falla, no se guarda nada.
    // Devuelve ['nuevos' => 3, 'actualizados' => 2, 'sin_cambios' => 1]
    public static function guardar(array $correctos, ?int $idUsuario, string $nombreArchivo, int $filasError): array
    {
        return DB::transaction(function () use ($correctos, $idUsuario, $nombreArchivo, $filasError) {
            $nuevos = 0;
            $actualizados = 0;
            $sinCambios = 0;

            foreach ($correctos as $reg) {
                $datos = $reg['limpio'];
                $idCategoria = isset($datos['categoria']) ? self::idCategoria($datos['categoria']) : null;
                $producto = Producto::where('codigo', $datos['codigo'])->first();

                if (!$producto) {
                    // PRODUCTO NUEVO: lo que no venga en el Excel va a 0. El stock entra como movimiento.
                    $producto = Producto::create([
                        'codigo' => $datos['codigo'],
                        'nombre' => $datos['nombre'],
                        'id_categoria' => $idCategoria,
                        'precio_compra' => $datos['precio_compra'] ?? 0,
                        'precio_venta' => $datos['precio_venta'],
                        'stock' => 0,
                        'stock_minimo' => $datos['stock_minimo'] ?? 0,
                    ]);
                    if (($datos['stock'] ?? 0) > 0) {
                        Movimiento::registrar($producto->id_producto, 'entrada', $datos['stock'],
                                              'Stock inicial (importación Excel)', $idUsuario);
                    }
                    $nuevos++;
                    continue;
                }

                // PRODUCTO QUE YA EXISTE: solo se cambia lo que viene en el Excel
                foreach (['nombre', 'precio_compra', 'precio_venta', 'stock_minimo'] as $campo) {
                    if (isset($datos[$campo])) {
                        $producto->$campo = $datos[$campo];
                    }
                }
                if ($idCategoria !== null) {
                    $producto->id_categoria = $idCategoria;
                }
                $haCambiado = $producto->isDirty();   // ¿ha cambiado algún dato?
                $producto->save();                    // Eloquent solo manda a la BD lo que ha cambiado

                // Si el Excel trae otro stock, se ajusta con un movimiento por la diferencia
                if (isset($datos['stock']) && $datos['stock'] != $producto->stock) {
                    $diferencia = $datos['stock'] - $producto->stock;
                    Movimiento::registrar($producto->id_producto, $diferencia > 0 ? 'entrada' : 'salida',
                                          abs($diferencia), 'Ajuste por importación Excel', $idUsuario);
                    $haCambiado = true;
                }

                if ($haCambiado) {
                    $actualizados++;
                } else {
                    $sinCambios++;
                }
            }

            // Dejamos constancia de la importación
            Importacion::create([
                'nombre_archivo' => mb_substr($nombreArchivo, 0, 255),
                'fecha' => now(),
                'filas_ok' => count($correctos),
                'filas_error' => $filasError,
                'id_usuario' => $idUsuario,
            ]);

            return ['nuevos' => $nuevos, 'actualizados' => $actualizados, 'sin_cambios' => $sinCambios];
        });
    }

    // Id de una categoría por su nombre, sin fijarse en tildes ni mayúsculas
    // ("Iluminacion" encuentra "Iluminación"). Si no existe, la crea.
    private static function idCategoria(string $nombre): int
    {
        foreach (Categoria::all() as $categoria) {
            if (self::normalizar($categoria->nombre) == self::normalizar($nombre)) {
                return $categoria->id_categoria;
            }
        }
        return Categoria::create(['nombre' => $nombre])->id_categoria;
    }
}

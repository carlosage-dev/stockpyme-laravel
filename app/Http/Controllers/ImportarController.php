<?php

namespace App\Http\Controllers;

use App\Excel\Importador;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

// IMPORTAR PRODUCTOS DESDE EXCEL en 4 pasos:
//   1. Subir el archivo  ->  2. Elegir qué columna es cada dato  ->  3. Revisar y corregir  ->  4. Guardar
// Lo que se lleva hecho se guarda en la sesión ('importacion'). No se toca la BD hasta el paso 4.
// Solo administradores (ver routes/web.php).
class ImportarController extends Controller
{
    // GET /importar -> enseña el paso en el que estamos
    public function mostrar(Request $request)
    {
        $importacion = session('importacion');

        // PASO 1: sin archivo subido -> formulario para subirlo
        if (!$importacion) {
            return view('importar.subir');
        }

        // PASO 3: filas ya validadas -> pantalla de revisión
        if (isset($importacion['registros'])) {
            return $this->pantallaRevision($importacion);
        }

        // PASO 2: archivo subido, falta elegir las columnas -> vista previa con desplegables
        $ruta = Storage::path($importacion['archivo']);
        try {
            $hojas = Importador::leerHojas($ruta);
            // Hoja: la que se elija en la URL (?hoja=1) o, la primera vez, la que tenga más datos
            $indiceHoja = $request->query('hoja', Importador::hojaConMasDatos($ruta));
            if (!ctype_digit((string) $indiceHoja) || $indiceHoja >= count($hojas)) {
                $indiceHoja = 0;
            }
            $filas = Importador::leerFilas($ruta, (int) $indiceHoja);
        } catch (\Throwable $e) {
            // El archivo está dañado o no es un Excel de verdad
            $this->borrarImportacion();
            return redirect()->route('importar')
                ->withErrors(['archivo' => 'No se ha podido leer el archivo. Comprueba que es un Excel o CSV válido.']);
        }

        $filaCabecera = Importador::detectarCabecera($filas);
        $cabecera = $filas[$filaCabecera] ?? [];
        // Qué campo hay en cada columna: lo que eligió antes de fallar, o lo que adivinamos por los títulos
        $mapa = Importador::adivinarMapa($cabecera);
        $campoDeColumna = old('columnas', array_flip($mapa));

        return view('importar.columnas', [
            'nombreArchivo' => $importacion['nombre_original'],
            'hojas' => $hojas,
            'indiceHoja' => (int) $indiceHoja,
            'filaCabecera' => $filaCabecera,
            'cabecera' => $cabecera,
            'campoDeColumna' => $campoDeColumna,
            'filasPrevia' => array_slice($filas, $filaCabecera + 1, 10),      // las 10 primeras filas de datos
            'totalFilasDatos' => count($filas) - $filaCabecera - 1,
        ]);
    }

    // POST /importar/subir -> PASO 1
    public function subir(Request $request)
    {
        $request->validate([
            // extensions: mira la extensión del nombre (.xlsx...). max en KB: 2048 = 2 MB
            'archivo' => 'required|file|extensions:xlsx,xls,csv|max:2048',
        ]);

        $this->borrarImportacion();             // por si había otra a medias
        $archivo = $request->file('archivo');

        // Se guarda en storage/app/private/importaciones con un nombre aleatorio, nunca con el original
        $extension = strtolower($archivo->getClientOriginalExtension());
        $ruta = $archivo->storeAs('importaciones', Str::random(20) . '.' . $extension);

        session(['importacion' => [
            'archivo' => $ruta,
            'nombre_original' => $archivo->getClientOriginalName(),
        ]]);
        return redirect()->route('importar');
    }

    // POST /importar/columnas -> PASO 2: con las columnas elegidas, se limpian y validan todas las filas
    public function columnas(Request $request)
    {
        $importacion = $this->importacionEnCurso();
        if (!$importacion) {
            return redirect()->route('importar');
        }

        [$mapa, $errores] = Importador::columnasAMapa((array) $request->input('columnas', []));
        $indiceHoja = (int) $request->input('hoja', 0);
        if (count($errores) > 0) {
            return redirect()->route('importar', ['hoja' => $indiceHoja])->withErrors($errores)->withInput();
        }

        $filas = Importador::leerFilas(Storage::path($importacion['archivo']), $indiceHoja);
        $registros = Importador::crearRegistros($filas, Importador::detectarCabecera($filas), $mapa);

        $importacion['mapa'] = $mapa;
        $importacion['registros'] = Importador::validarRegistros($registros);
        session(['importacion' => $importacion]);
        return redirect()->route('importar');
    }

    // POST /importar/revalidar -> PASO 3: el usuario ha corregido filas con errores
    public function revalidar(Request $request)
    {
        $importacion = $this->importacionEnCurso();
        if (!isset($importacion['registros'])) {
            return redirect()->route('importar');
        }

        $registros = $importacion['registros'];
        foreach ((array) $request->input('filas', []) as $n => $valores) {
            if (!isset($registros[$n]) || !is_array($valores)) {
                continue;
            }
            // Si estaba "en edición", sale de ella: si ya no tiene errores volverá a correctas
            unset($registros[$n]['en_edicion']);
            // Se cambian los valores originales por los que ha escrito el usuario
            foreach ($registros[$n]['raw'] as $campo => $valorAnterior) {
                if (isset($valores[$campo])) {
                    $registros[$n]['raw'][$campo] = trim((string) $valores[$campo]);
                }
            }
        }

        $importacion['registros'] = Importador::validarRegistros($registros);
        session(['importacion' => $importacion]);
        return redirect()->route('importar');
    }

    // POST /importar/editar -> devuelve una fila correcta a la tabla de edición
    public function editar(Request $request)
    {
        $importacion = $this->importacionEnCurso();
        $n = (string) $request->input('n', '');
        if (ctype_digit($n) && isset($importacion['registros'][$n])) {
            $importacion['registros'][$n]['en_edicion'] = true;
            session(['importacion' => $importacion]);
        }
        return redirect()->route('importar');
    }

    // POST /importar/confirmar -> PASO 4: se guardan las filas correctas
    public function confirmar()
    {
        $importacion = $this->importacionEnCurso();
        if (!isset($importacion['registros'])) {
            return redirect()->route('importar');
        }

        // Solo las filas sin errores (se mantiene el número de fila como clave)
        $correctos = [];
        foreach ($importacion['registros'] as $n => $reg) {
            if ($this->esCorrecto($reg)) {
                $correctos[$n] = $reg;
            }
        }
        $numErrores = count($importacion['registros']) - count($correctos);
        if (count($correctos) == 0) {
            return redirect()->route('importar')->withErrors(['No hay ninguna fila correcta para importar.']);
        }

        $resultado = Importador::guardar($correctos, auth()->id(), $importacion['nombre_original'], $numErrores);
        $this->borrarImportacion();

        return redirect()->route('importar')->with('ok', "Importación completada: {$resultado['nuevos']} productos nuevos, "
            . "{$resultado['actualizados']} actualizados, {$resultado['sin_cambios']} sin cambios "
            . "y $numErrores filas con errores descartadas.");
    }

    // POST /importar/volver -> volver a elegir las columnas
    public function volver()
    {
        $importacion = $this->importacionEnCurso();
        if ($importacion) {
            unset($importacion['registros'], $importacion['mapa']);
            session(['importacion' => $importacion]);
        }
        return redirect()->route('importar');
    }

    // POST /importar/cancelar -> se borra el archivo subido y se vuelve a empezar
    public function cancelar()
    {
        $this->borrarImportacion();
        return redirect()->route('importar');
    }

    // ---------------------------------------------------------------------------------------------

    private function pantallaRevision(array $importacion)
    {
        // Se separan las filas correctas y las que tienen errores (guardando su posición $n para poder editarlas)
        $correctos = [];
        $conErrores = [];               // las que tienen errores y las que el usuario ha mandado a editar
        $numNuevos = 0;
        $numSinCambios = 0;
        foreach ($importacion['registros'] as $n => $reg) {
            if ($this->esCorrecto($reg)) {
                $correctos[$n] = $reg;
                if (!$reg['existe']) {
                    $numNuevos++;
                } elseif (count($reg['cambios']) == 0) {
                    $numSinCambios++;
                }
            } else {
                $conErrores[$n] = $reg;
            }
        }

        return view('importar.revisar', [
            'nombreArchivo' => $importacion['nombre_original'],
            'mapa' => $importacion['mapa'],
            'correctos' => $correctos,
            'conErrores' => $conErrores,
            'numNuevos' => $numNuevos,
            'numSinCambios' => $numSinCambios,
        ]);
    }

    // Una fila es correcta si no tiene errores y no está "en edición"
    private function esCorrecto(array $reg): bool
    {
        return count($reg['errores']) == 0 && !isset($reg['en_edicion']);
    }

    private function importacionEnCurso(): ?array
    {
        return session('importacion');
    }

    // Borra el archivo subido y los datos de la importación de la sesión
    private function borrarImportacion(): void
    {
        $importacion = session('importacion');
        if ($importacion) {
            Storage::delete($importacion['archivo']);
            session()->forget('importacion');
        }
    }
}

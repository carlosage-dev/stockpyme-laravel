<?php

use App\Http\Controllers\ExportarController;
use App\Http\Controllers\ImportarController;
use App\Http\Controllers\InicioController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\MovimientoController;
use App\Http\Controllers\ProductoController;
use App\Http\Controllers\UsuarioController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| RUTAS: qué controlador atiende cada dirección
|--------------------------------------------------------------------------
| Route::get('/direccion', [Controlador::class, 'metodo'])->name('nombre');
| Con ->name() se enlaza desde las vistas con route('nombre'), sin escribir la URL a mano.
| Los "middleware" se ejecutan antes del controlador:
|   guest = solo sin sesión · auth = solo con sesión · admin = solo administradores
*/

// ---------- Sin sesión iniciada ----------
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'mostrar'])->name('login');
    // El freno a quien prueba contraseñas está dentro de LoginController::entrar()
    Route::post('/login', [LoginController::class, 'entrar']);
});

// ---------- Con sesión iniciada (admin y empleado) ----------
Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'salir'])->name('logout');
    Route::get('/', [InicioController::class, 'index'])->name('inicio');

    // Inventario: ver productos y sus fotos, registrar movimientos y exportar a Excel
    Route::get('/productos', [ProductoController::class, 'index'])->name('productos.index');
    Route::get('/productos/exportar', [ExportarController::class, 'inventario'])->name('productos.exportar');
    Route::get('/productos/{producto}/foto', [ProductoController::class, 'foto'])->name('productos.foto');
    Route::get('/movimientos', [MovimientoController::class, 'index'])->name('movimientos.index');
    Route::post('/movimientos', [MovimientoController::class, 'store'])->name('movimientos.store');
    Route::get('/movimientos/exportar', [ExportarController::class, 'movimientos'])->name('movimientos.exportar');

    // ---------- Solo administradores ----------
    Route::middleware('admin')->group(function () {
        // Crear, cambiar y borrar productos ({producto} = el id; Laravel busca el Producto solo, o da 404)
        Route::resource('productos', ProductoController::class)->except(['index', 'show']);
        Route::get('/productos/{producto}/borrar', [ProductoController::class, 'confirmarBorrado'])->name('productos.borrar');

        // Importar productos desde Excel (4 pasos, ver ImportarController)
        Route::get('/importar', [ImportarController::class, 'mostrar'])->name('importar');
        Route::post('/importar/subir', [ImportarController::class, 'subir'])->name('importar.subir');
        Route::post('/importar/columnas', [ImportarController::class, 'columnas'])->name('importar.columnas');
        Route::post('/importar/revalidar', [ImportarController::class, 'revalidar'])->name('importar.revalidar');
        Route::post('/importar/editar', [ImportarController::class, 'editar'])->name('importar.editar');
        Route::post('/importar/confirmar', [ImportarController::class, 'confirmar'])->name('importar.confirmar');
        Route::post('/importar/volver', [ImportarController::class, 'volver'])->name('importar.volver');
        Route::post('/importar/cancelar', [ImportarController::class, 'cancelar'])->name('importar.cancelar');

        // resource = las 7 rutas de un CRUD de una vez (index, create, store, show, edit, update, destroy)
        Route::resource('usuarios', UsuarioController::class)->except('show');
        Route::get('/usuarios/{usuario}/borrar', [UsuarioController::class, 'confirmarBorrado'])->name('usuarios.borrar');
    });
});

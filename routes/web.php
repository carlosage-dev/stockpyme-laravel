<?php

use App\Http\Controllers\InicioController;
use App\Http\Controllers\LoginController;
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

    // ---------- Solo administradores ----------
    Route::middleware('admin')->group(function () {
        // resource = las 7 rutas de un CRUD de una vez (index, create, store, show, edit, update, destroy)
        Route::resource('usuarios', UsuarioController::class)->except('show');
        Route::get('/usuarios/{usuario}/borrar', [UsuarioController::class, 'confirmarBorrado'])->name('usuarios.borrar');
    });
});

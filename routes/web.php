<?php

use App\Http\Controllers\ClienteController;
use App\Http\Controllers\ExportarController;
use App\Http\Controllers\FacturaController;
use App\Http\Controllers\ImportarController;
use App\Http\Controllers\InformeController;
use App\Http\Controllers\InicioController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\MovimientoController;
use App\Http\Controllers\PedidoClienteController;
use App\Http\Controllers\PedidoProveedorController;
use App\Http\Controllers\PresupuestoController;
use App\Http\Controllers\ProductoController;
use App\Http\Controllers\ProveedorController;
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

    // Ventas: clientes, presupuestos y pedidos de cliente
    // resource = las 7 rutas de un CRUD de una vez (index, create, store, show, edit, update, destroy)
    Route::resource('clientes', ClienteController::class);
    Route::get('/clientes/{cliente}/borrar', [ClienteController::class, 'confirmarBorrado'])->name('clientes.borrar');

    // En presupuestos y pedidos, store y update reciben TODOS los botones del editor (ver App\Documentos\Editor)
    Route::resource('presupuestos', PresupuestoController::class);
    Route::get('/presupuestos/{presupuesto}/borrar', [PresupuestoController::class, 'confirmarBorrado'])->name('presupuestos.borrar');
    Route::post('/presupuestos/{presupuesto}/estado', [PresupuestoController::class, 'cambiarEstado'])->name('presupuestos.estado');
    Route::post('/presupuestos/{presupuesto}/pedido', [PresupuestoController::class, 'enviarAPedido'])->name('presupuestos.pedido');
    Route::get('/presupuestos/{presupuesto}/pdf', [PresupuestoController::class, 'pdf'])->name('presupuestos.pdf');

    // {pedido} = el id; Laravel busca el PedidoCliente solo (por el tipo que pone en el controlador)
    Route::resource('pedidos', PedidoClienteController::class);
    Route::get('/pedidos/{pedido}/borrar', [PedidoClienteController::class, 'confirmarBorrado'])->name('pedidos.borrar');
    Route::get('/pedidos/{pedido}/servir', [PedidoClienteController::class, 'servir'])->name('pedidos.servir');
    Route::post('/pedidos/{pedido}/servir', [PedidoClienteController::class, 'registrarServicio']);
    Route::get('/pedidos/{pedido}/cancelar', [PedidoClienteController::class, 'confirmarCancelacion'])->name('pedidos.cancelar');
    Route::post('/pedidos/{pedido}/cancelar', [PedidoClienteController::class, 'cancelar']);
    Route::get('/pedidos/{pedido}/pdf', [PedidoClienteController::class, 'pdf'])->name('pedidos.pdf');

    // Facturas: se crean desde un pedido servido y no se cambian ni se borran (solo index y show del resource)
    Route::get('/pedidos/{pedido}/facturar', [FacturaController::class, 'create'])->name('facturas.create');
    Route::post('/pedidos/{pedido}/facturar', [FacturaController::class, 'store'])->name('facturas.store');
    Route::resource('facturas', FacturaController::class)->only(['index', 'show']);
    Route::post('/facturas/{factura}/cobro', [FacturaController::class, 'cobro'])->name('facturas.cobro');
    Route::get('/facturas/{factura}/pdf', [FacturaController::class, 'pdf'])->name('facturas.pdf');

    // Informes con gráficos (el empleado ve el valor del stock a precio de venta)
    Route::get('/informes', [InformeController::class, 'index'])->name('informes');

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

        // Compras: proveedores y pedidos a proveedor (/compras, {compra} = el id del pedido)
        // parameters(): Laravel saca el nombre de {proveedor} quitando la "s" en inglés ("proveedore"): se lo decimos nosotros
        Route::resource('proveedores', ProveedorController::class)->parameters(['proveedores' => 'proveedor']);
        Route::get('/proveedores/{proveedor}/borrar', [ProveedorController::class, 'confirmarBorrado'])->name('proveedores.borrar');

        Route::resource('compras', PedidoProveedorController::class);
        Route::get('/compras/{compra}/borrar', [PedidoProveedorController::class, 'confirmarBorrado'])->name('compras.borrar');
        Route::post('/compras/{compra}/enviar', [PedidoProveedorController::class, 'enviar'])->name('compras.enviar');
        Route::get('/compras/{compra}/recibir', [PedidoProveedorController::class, 'recibir'])->name('compras.recibir');
        Route::post('/compras/{compra}/recibir', [PedidoProveedorController::class, 'registrarRecepcion']);
        Route::get('/compras/{compra}/cancelar', [PedidoProveedorController::class, 'confirmarCancelacion'])->name('compras.cancelar');
        Route::post('/compras/{compra}/cancelar', [PedidoProveedorController::class, 'cancelar']);
        Route::get('/compras/{compra}/cerrar', [PedidoProveedorController::class, 'confirmarCierre'])->name('compras.cerrar');
        Route::post('/compras/{compra}/cerrar', [PedidoProveedorController::class, 'cerrar']);
        Route::get('/compras/{compra}/pdf', [PedidoProveedorController::class, 'pdf'])->name('compras.pdf');

        Route::resource('usuarios', UsuarioController::class)->except('show');
        Route::get('/usuarios/{usuario}/borrar', [UsuarioController::class, 'confirmarBorrado'])->name('usuarios.borrar');
    });
});

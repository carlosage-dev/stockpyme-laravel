<?php

namespace App\Http\Controllers;

use App\Models\Factura;
use App\Models\Movimiento;
use App\Models\PedidoCliente;
use App\Models\Producto;

// PÁGINA DE INICIO: un resumen del almacén y de las ventas
class InicioController extends Controller
{
    public function index()
    {
        // Productos por debajo del stock mínimo (scope bajoMinimo() del modelo Producto)
        $bajoMinimo = Producto::bajoMinimo()->orderBy('codigo')->get();
        $totalProductos = Producto::count();

        // Pedidos de clientes que faltan por servir (del todo o en parte)
        $pedidosPorServir = PedidoCliente::whereIn('estado', ['pendiente', 'parcial'])->get();

        // Facturas sin cobrar
        $facturasPendientes = Factura::where('estado', 'pendiente')->get();

        // Los 6 últimos movimientos. with() trae también su producto y su usuario en la misma consulta
        $ultimosMovimientos = Movimiento::with(['producto', 'usuario'])
            ->orderByDesc('fecha')
            ->orderByDesc('id_movimiento')
            ->limit(6)
            ->get();

        // compact('a', 'b') = ['a' => $a, 'b' => $b]: las variables que recibe la vista
        return view('inicio', compact('bajoMinimo', 'totalProductos', 'pedidosPorServir',
                                      'facturasPendientes', 'ultimosMovimientos'));
    }
}

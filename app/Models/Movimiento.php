<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Movimiento extends Model
{
    protected $table = 'movimientos';
    protected $primaryKey = 'id_movimiento';
    public $timestamps = false;              // la columna fecha la pone la BD (DEFAULT CURRENT_TIMESTAMP) o nosotros
    protected $fillable = ['id_producto', 'tipo', 'cantidad', 'fecha', 'id_usuario', 'observaciones',
                           'id_pedido_proveedor', 'id_pedido_cliente'];

    protected function casts(): array
    {
        return ['fecha' => 'datetime', 'cantidad' => 'integer'];
    }

    // REGISTRAR UNA ENTRADA O SALIDA: cambia el stock del producto y guarda el movimiento.
    // Las dos cosas van en una TRANSACCIÓN: o se hacen las dos, o ninguna.
    // Devuelve false si es una salida y no hay stock suficiente (el stock nunca queda negativo).
    // $extra: datos que se añaden al movimiento, por ejemplo ['id_pedido_cliente' => 5]
    public static function registrar(int $idProducto, string $tipo, int $cantidad, ?string $observaciones,
                                     ?int $idUsuario, array $extra = []): bool
    {
        return DB::transaction(function () use ($idProducto, $tipo, $cantidad, $observaciones, $idUsuario, $extra) {
            $consulta = Producto::where('id_producto', $idProducto);

            if ($tipo == 'entrada') {
                $cambiados = $consulta->increment('stock', $cantidad);
            } else {
                // Solo resta si hay bastante: "update ... set stock = stock - 3 where ... and stock >= 3"
                $cambiados = $consulta->where('stock', '>=', $cantidad)->decrement('stock', $cantidad);
            }

            if ($cambiados != 1) {
                return false;          // no existe el producto o no hay stock: no se ha cambiado nada
            }

            Movimiento::create([
                'id_producto' => $idProducto,
                'tipo' => $tipo,
                'cantidad' => $cantidad,
                'fecha' => now(),      // la hora la pone PHP (zona de Madrid), también con SQLite
                'observaciones' => $observaciones,
                'id_usuario' => $idUsuario,
            ] + $extra);

            return true;
        });
    }

    // SCOPE con los filtros de la pantalla de Movimientos (ver MovimientoController::leerFiltros)
    // Movimiento::filtrar(['buscar' => 'CAB', 'categoria' => '', 'desde' => '2026-12-01', 'hasta' => ''])
    public function scopeFiltrar($consulta, array $filtros)
    {
        // whereHas: movimientos cuyo producto cumple la condición
        if ($filtros['buscar'] != '' || $filtros['categoria'] != '') {
            $consulta->whereHas('producto', function ($q) use ($filtros) {
                $q->buscar($filtros['buscar'])->deCategoria($filtros['categoria']);
            });
        }
        if ($filtros['desde'] != '') {
            $consulta->where('fecha', '>=', $filtros['desde'] . ' 00:00:00');
        }
        if ($filtros['hasta'] != '') {
            $consulta->where('fecha', '<=', $filtros['hasta'] . ' 23:59:59');
        }
        return $consulta;
    }

    public function producto()
    {
        return $this->belongsTo(Producto::class, 'id_producto', 'id_producto');
    }

    public function usuario()
    {
        return $this->belongsTo(Usuario::class, 'id_usuario', 'id_usuario');
    }

    public function pedidoProveedor()
    {
        return $this->belongsTo(PedidoProveedor::class, 'id_pedido_proveedor', 'id_pedido_proveedor');
    }

    public function pedidoCliente()
    {
        return $this->belongsTo(PedidoCliente::class, 'id_pedido_cliente', 'id_pedido_cliente');
    }
}

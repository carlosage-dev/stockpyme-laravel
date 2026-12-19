<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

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

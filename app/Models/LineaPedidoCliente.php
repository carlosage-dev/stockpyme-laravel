<?php

namespace App\Models;

use App\Models\Traits\EsLineaDeDocumento;
use Illuminate\Database\Eloquent\Model;

class LineaPedidoCliente extends Model
{
    use EsLineaDeDocumento;

    protected $table = 'lineas_pedido_cliente';
    protected $primaryKey = 'id_linea';
    public $timestamps = false;
    protected $fillable = ['id_pedido_cliente', 'orden', 'tipo', 'id_producto', 'codigo', 'descripcion',
                           'cantidad', 'cantidad_servida', 'precio_unitario', 'descuento', 'iva'];

    protected function casts(): array
    {
        return ['cantidad' => 'decimal:2', 'cantidad_servida' => 'decimal:2',
                'precio_unitario' => 'decimal:2', 'descuento' => 'decimal:2', 'iva' => 'decimal:2'];
    }

    public function pedido()
    {
        return $this->belongsTo(PedidoCliente::class, 'id_pedido_cliente', 'id_pedido_cliente');
    }

    public function producto()
    {
        return $this->belongsTo(Producto::class, 'id_producto', 'id_producto');
    }
}

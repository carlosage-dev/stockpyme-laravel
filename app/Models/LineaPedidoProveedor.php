<?php

namespace App\Models;

use App\Models\Traits\EsLineaDeDocumento;
use Illuminate\Database\Eloquent\Model;

class LineaPedidoProveedor extends Model
{
    use EsLineaDeDocumento;

    protected $table = 'lineas_pedido_proveedor';
    protected $primaryKey = 'id_linea';
    public $timestamps = false;
    protected $fillable = ['id_pedido_proveedor', 'orden', 'tipo', 'id_producto', 'codigo', 'descripcion',
                           'cantidad', 'cantidad_recibida', 'precio_unitario', 'descuento', 'iva'];

    protected function casts(): array
    {
        return ['cantidad' => 'integer', 'cantidad_recibida' => 'integer',
                'precio_unitario' => 'decimal:2', 'descuento' => 'decimal:2', 'iva' => 'decimal:2'];
    }

    public function pedido()
    {
        return $this->belongsTo(PedidoProveedor::class, 'id_pedido_proveedor', 'id_pedido_proveedor');
    }

    public function producto()
    {
        return $this->belongsTo(Producto::class, 'id_producto', 'id_producto');
    }
}

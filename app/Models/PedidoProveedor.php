<?php

namespace App\Models;

use App\Models\Traits\TieneLineas;
use Illuminate\Database\Eloquent\Model;

class PedidoProveedor extends Model
{
    use TieneLineas;

    protected $table = 'pedidos_proveedor';
    protected $primaryKey = 'id_pedido_proveedor';
    const CREATED_AT = 'fecha_creacion';
    const UPDATED_AT = null;
    protected $fillable = ['anio', 'secuencia', 'numero', 'fecha', 'estado', 'id_proveedor',
                           'condiciones', 'total', 'id_usuario'];

    protected function casts(): array
    {
        return ['fecha' => 'date', 'fecha_creacion' => 'datetime', 'total' => 'decimal:2'];
    }

    public function lineas()
    {
        return $this->hasMany(LineaPedidoProveedor::class, 'id_pedido_proveedor', 'id_pedido_proveedor')->orderBy('orden');
    }

    public function proveedor()
    {
        return $this->belongsTo(Proveedor::class, 'id_proveedor', 'id_proveedor');
    }

    public function usuario()
    {
        return $this->belongsTo(Usuario::class, 'id_usuario', 'id_usuario');
    }

    // Entradas de stock que se registraron al recibir este pedido
    public function movimientos()
    {
        return $this->hasMany(Movimiento::class, 'id_pedido_proveedor', 'id_pedido_proveedor');
    }
}

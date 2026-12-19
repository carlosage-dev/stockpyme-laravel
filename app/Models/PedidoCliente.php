<?php

namespace App\Models;

use App\Models\Traits\TieneLineas;
use Illuminate\Database\Eloquent\Model;

class PedidoCliente extends Model
{
    use TieneLineas;

    protected $table = 'pedidos_cliente';
    protected $primaryKey = 'id_pedido_cliente';
    const CREATED_AT = 'fecha_creacion';
    const UPDATED_AT = null;
    protected $fillable = ['anio', 'secuencia', 'numero', 'fecha', 'estado', 'id_presupuesto',
                           'id_cliente', 'cliente_nombre', 'cliente_nif', 'cliente_direccion',
                           'cliente_email', 'cliente_telefono', 'condiciones', 'total', 'id_usuario'];

    protected function casts(): array
    {
        return ['fecha' => 'date', 'fecha_creacion' => 'datetime', 'total' => 'decimal:2'];
    }

    public function lineas()
    {
        return $this->hasMany(LineaPedidoCliente::class, 'id_pedido_cliente', 'id_pedido_cliente')->orderBy('orden');
    }

    public function cliente()
    {
        return $this->belongsTo(Cliente::class, 'id_cliente', 'id_cliente');
    }

    public function presupuesto()
    {
        return $this->belongsTo(Presupuesto::class, 'id_presupuesto', 'id_presupuesto');
    }

    public function usuario()
    {
        return $this->belongsTo(Usuario::class, 'id_usuario', 'id_usuario');
    }

    // Relación 1:1 -> su factura (o null si todavía no se ha facturado)
    public function factura()
    {
        return $this->hasOne(Factura::class, 'id_pedido_cliente', 'id_pedido_cliente');
    }

    // Salidas de stock que se registraron al servir este pedido
    public function movimientos()
    {
        return $this->hasMany(Movimiento::class, 'id_pedido_cliente', 'id_pedido_cliente');
    }
}

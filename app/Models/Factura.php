<?php

namespace App\Models;

use App\Models\Traits\TieneLineas;
use Illuminate\Database\Eloquent\Model;

class Factura extends Model
{
    use TieneLineas;

    protected $table = 'facturas';
    protected $primaryKey = 'id_factura';
    const CREATED_AT = 'fecha_creacion';
    const UPDATED_AT = null;
    protected $fillable = ['anio', 'secuencia', 'numero', 'fecha', 'vencimiento', 'forma_pago', 'estado',
                           'fecha_cobro', 'id_pedido_cliente', 'id_cliente', 'cliente_nombre', 'cliente_nif',
                           'cliente_direccion', 'cliente_email', 'cliente_telefono', 'condiciones',
                           'base', 'cuota_iva', 'total', 'id_usuario'];

    protected function casts(): array
    {
        return [
            'fecha' => 'date',
            'vencimiento' => 'date',
            'fecha_cobro' => 'date',
            'fecha_creacion' => 'datetime',
            'base' => 'decimal:2',
            'cuota_iva' => 'decimal:2',
            'total' => 'decimal:2',
        ];
    }

    public function lineas()
    {
        return $this->hasMany(LineaFactura::class, 'id_factura', 'id_factura')->orderBy('orden');
    }

    public function pedido()
    {
        return $this->belongsTo(PedidoCliente::class, 'id_pedido_cliente', 'id_pedido_cliente');
    }

    public function cliente()
    {
        return $this->belongsTo(Cliente::class, 'id_cliente', 'id_cliente');
    }

    public function usuario()
    {
        return $this->belongsTo(Usuario::class, 'id_usuario', 'id_usuario');
    }
}

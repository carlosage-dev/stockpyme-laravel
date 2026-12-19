<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Cliente extends Model
{
    protected $table = 'clientes';
    protected $primaryKey = 'id_cliente';
    const CREATED_AT = 'fecha_alta';
    const UPDATED_AT = null;
    protected $fillable = ['nombre', 'tipo', 'nif', 'email', 'telefono', 'direccion'];

    protected function casts(): array
    {
        return ['fecha_alta' => 'datetime'];
    }

    public function presupuestos()
    {
        return $this->hasMany(Presupuesto::class, 'id_cliente', 'id_cliente');
    }

    public function pedidos()
    {
        return $this->hasMany(PedidoCliente::class, 'id_cliente', 'id_cliente');
    }

    public function facturas()
    {
        return $this->hasMany(Factura::class, 'id_cliente', 'id_cliente');
    }
}

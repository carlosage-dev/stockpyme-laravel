<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Proveedor extends Model
{
    protected $table = 'proveedores';
    protected $primaryKey = 'id_proveedor';
    const CREATED_AT = 'fecha_alta';
    const UPDATED_AT = null;
    protected $fillable = ['nombre', 'cif', 'contacto', 'email', 'telefono', 'direccion'];

    protected function casts(): array
    {
        return ['fecha_alta' => 'datetime'];
    }

    public function productos()
    {
        return $this->hasMany(Producto::class, 'id_proveedor', 'id_proveedor');
    }

    public function pedidos()
    {
        return $this->hasMany(PedidoProveedor::class, 'id_proveedor', 'id_proveedor');
    }
}

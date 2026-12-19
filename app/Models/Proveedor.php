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

    // Relación 1:N -> los productos que lo tienen como proveedor habitual
    public function productos()
    {
        return $this->hasMany(Producto::class, 'id_proveedor', 'id_proveedor');
    }

    public function pedidos()
    {
        return $this->hasMany(PedidoProveedor::class, 'id_proveedor', 'id_proveedor');
    }

    // Si tiene pedidos no se borra: su ficha es donde se consultan.
    // (Sus productos no lo impiden: al borrarlo se quedan "sin proveedor", la clave ajena es nullOnDelete)
    public function tienePedidos(): bool
    {
        return $this->pedidos()->exists();
    }

    // Buscador del listado: nombre, CIF, persona de contacto, email o teléfono
    public function scopeBuscar($consulta, string $texto)
    {
        if ($texto == '') {
            return $consulta;
        }
        return $consulta->where(function ($q) use ($texto) {
            $q->where('nombre', 'like', "%$texto%")
              ->orWhere('cif', 'like', "%$texto%")
              ->orWhere('contacto', 'like', "%$texto%")
              ->orWhere('email', 'like', "%$texto%")
              ->orWhere('telefono', 'like', "%$texto%");
        });
    }

    // Texto de las sugerencias del editor de pedidos: "#2 | Iluminación Global S.A. (A11223344)"
    public function textoSugerencia(): string
    {
        return '#' . $this->id_proveedor . ' | ' . $this->nombre . ' (' . $this->cif . ')';
    }
}

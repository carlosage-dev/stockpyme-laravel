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

    public function esParticular(): bool
    {
        return $this->tipo == 'particular';
    }

    // Si tiene presupuestos, pedidos o facturas no se borra: su ficha es donde se consultan
    public function tieneDocumentos(): bool
    {
        return $this->presupuestos()->exists() || $this->pedidos()->exists() || $this->facturas()->exists();
    }

    // Buscador del listado: nombre, NIF, email o teléfono
    public function scopeBuscar($consulta, string $texto)
    {
        if ($texto == '') {
            return $consulta;
        }
        return $consulta->where(function ($q) use ($texto) {
            $q->where('nombre', 'like', "%$texto%")
              ->orWhere('nif', 'like', "%$texto%")
              ->orWhere('email', 'like', "%$texto%")
              ->orWhere('telefono', 'like', "%$texto%");
        });
    }

    // Texto de las sugerencias del editor de documentos: "#3 | Instalaciones Pérez S.L. (B12345678)"
    public function textoSugerencia(): string
    {
        return '#' . $this->id_cliente . ' | ' . $this->nombre . ($this->nif ? ' (' . $this->nif . ')' : '');
    }
}

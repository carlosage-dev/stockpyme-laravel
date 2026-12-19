<?php

namespace App\Models;

use App\Models\Traits\TieneLineas;
use Illuminate\Database\Eloquent\Model;

class Presupuesto extends Model
{
    use TieneLineas;

    protected $table = 'presupuestos';
    protected $primaryKey = 'id_presupuesto';
    const CREATED_AT = 'fecha_creacion';
    const UPDATED_AT = null;
    protected $fillable = ['anio', 'secuencia', 'numero', 'fecha', 'validez_dias', 'estado',
                           'id_cliente', 'cliente_nombre', 'cliente_nif', 'cliente_direccion',
                           'cliente_email', 'cliente_telefono', 'condiciones', 'total', 'id_usuario'];

    protected function casts(): array
    {
        return ['fecha' => 'date', 'fecha_creacion' => 'datetime', 'total' => 'decimal:2'];
    }

    public function lineas()
    {
        return $this->hasMany(LineaPresupuesto::class, 'id_presupuesto', 'id_presupuesto')->orderBy('orden');
    }

    public function cliente()
    {
        return $this->belongsTo(Cliente::class, 'id_cliente', 'id_cliente');
    }

    public function usuario()
    {
        return $this->belongsTo(Usuario::class, 'id_usuario', 'id_usuario');
    }

    // Relación 1:1 -> el pedido que se hizo desde este presupuesto (o null)
    public function pedido()
    {
        return $this->hasOne(PedidoCliente::class, 'id_presupuesto', 'id_presupuesto');
    }
}

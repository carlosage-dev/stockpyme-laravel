<?php

namespace App\Models;

use App\Models\Traits\EsLineaDeDocumento;
use Illuminate\Database\Eloquent\Model;

class LineaPresupuesto extends Model
{
    use EsLineaDeDocumento;

    protected $table = 'lineas_presupuesto';
    protected $primaryKey = 'id_linea';
    public $timestamps = false;
    protected $fillable = ['id_presupuesto', 'orden', 'tipo', 'id_producto', 'codigo', 'descripcion',
                           'cantidad', 'precio_unitario', 'descuento', 'iva'];

    protected function casts(): array
    {
        return ['cantidad' => 'decimal:2', 'precio_unitario' => 'decimal:2', 'descuento' => 'decimal:2', 'iva' => 'decimal:2'];
    }

    public function presupuesto()
    {
        return $this->belongsTo(Presupuesto::class, 'id_presupuesto', 'id_presupuesto');
    }

    public function producto()
    {
        return $this->belongsTo(Producto::class, 'id_producto', 'id_producto');
    }
}

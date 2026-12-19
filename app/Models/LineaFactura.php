<?php

namespace App\Models;

use App\Models\Traits\EsLineaDeDocumento;
use Illuminate\Database\Eloquent\Model;

class LineaFactura extends Model
{
    use EsLineaDeDocumento;

    protected $table = 'lineas_factura';
    protected $primaryKey = 'id_linea';
    public $timestamps = false;
    protected $fillable = ['id_factura', 'orden', 'tipo', 'id_producto', 'codigo', 'descripcion',
                           'cantidad', 'precio_unitario', 'descuento', 'iva'];

    protected function casts(): array
    {
        return ['cantidad' => 'decimal:2', 'precio_unitario' => 'decimal:2', 'descuento' => 'decimal:2', 'iva' => 'decimal:2'];
    }

    public function factura()
    {
        return $this->belongsTo(Factura::class, 'id_factura', 'id_factura');
    }
}

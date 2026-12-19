<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Producto extends Model
{
    protected $table = 'productos';
    protected $primaryKey = 'id_producto';
    public $timestamps = false;
    protected $fillable = ['codigo', 'nombre', 'id_categoria', 'id_proveedor',
                           'precio_compra', 'precio_venta', 'stock', 'stock_minimo', 'foto'];

    // "casts": de qué tipo es cada columna al leerla en PHP
    protected function casts(): array
    {
        return [
            'precio_compra' => 'decimal:2',
            'precio_venta' => 'decimal:2',
            'stock' => 'integer',
            'stock_minimo' => 'integer',
        ];
    }

    // Relación N:1 -> $producto->categoria devuelve su Categoria (o null)
    public function categoria()
    {
        return $this->belongsTo(Categoria::class, 'id_categoria', 'id_categoria');
    }

    public function proveedor()
    {
        return $this->belongsTo(Proveedor::class, 'id_proveedor', 'id_proveedor');
    }

    public function movimientos()
    {
        return $this->hasMany(Movimiento::class, 'id_producto', 'id_producto');
    }

    public function estaBajoMinimo(): bool
    {
        return $this->stock < $this->stock_minimo;
    }

    // SCOPE: un trozo de consulta con nombre. Se usa así: Producto::bajoMinimo()->get()
    public function scopeBajoMinimo($consulta)
    {
        return $consulta->whereColumn('stock', '<', 'stock_minimo');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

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

    // Las líneas de pedidos a proveedor en las que aparece (para saber cuánto hay pedido y sin llegar)
    public function lineasCompra()
    {
        return $this->hasMany(LineaPedidoProveedor::class, 'id_producto', 'id_producto');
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

    // Producto::buscar('led') -> los que tienen "led" en el código o en el nombre
    public function scopeBuscar($consulta, ?string $texto)
    {
        if ($texto === null || $texto === '') {
            return $consulta;
        }
        // Los dos "like" van entre paréntesis (un where con función) para no mezclarse con otros filtros
        return $consulta->where(function ($q) use ($texto) {
            $q->where('codigo', 'like', "%$texto%")
              ->orWhere('nombre', 'like', "%$texto%");
        });
    }

    // Producto::deCategoria(2) -> los de la categoría 2 · deCategoria('sin') -> los que no tienen · '' -> todos
    public function scopeDeCategoria($consulta, ?string $categoria)
    {
        if ($categoria === 'sin') {
            return $consulta->whereNull('id_categoria');
        }
        if ($categoria !== null && $categoria !== '') {
            return $consulta->where('id_categoria', $categoria);
        }
        return $consulta;
    }

    // Barra de stock del listado: llena cuando hay el doble del mínimo o más
    public function porcentajeStock(): int
    {
        if ($this->stock_minimo <= 0) {
            return 100;
        }
        return max(0, min(100, (int) round($this->stock * 100 / ($this->stock_minimo * 2))));
    }

    // ¿Aparece en algún movimiento, presupuesto, pedido o factura?
    // Si es así no se deja borrar, para no perder el historial.
    public function tieneHistorial(): bool
    {
        if ($this->movimientos()->exists()) {
            return true;
        }
        foreach (['lineas_presupuesto', 'lineas_pedido_cliente', 'lineas_pedido_proveedor', 'lineas_factura'] as $tabla) {
            if (DB::table($tabla)->where('id_producto', $this->id_producto)->exists()) {
                return true;
            }
        }
        return false;
    }
}

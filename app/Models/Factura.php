<?php

namespace App\Models;

use App\Models\Traits\TieneLineas;
use App\Models\Traits\TieneNumero;
use Illuminate\Database\Eloquent\Model;

// FACTURA: sale de un pedido SERVIDO (1 pedido = 1 factura) y copia su cliente, sus líneas y sus totales.
// Una factura emitida no se cambia ni se borra: solo se marca como cobrada (o se deshace el cobro).
// Estado en la BD: pendiente o cobrada. "Vencida" no se guarda: es una pendiente cuyo vencimiento ya ha pasado.
class Factura extends Model
{
    use TieneLineas, TieneNumero;

    const PREFIJO = 'FAC';                      // FAC-0001/2026

    // Formas de pago que se pueden elegir (valor en la BD => texto que se enseña)
    const FORMAS_PAGO = [
        'transferencia' => 'Transferencia bancaria',
        'tarjeta' => 'Tarjeta',
        'efectivo' => 'Efectivo',
        'recibo' => 'Recibo domiciliado',
    ];

    // Estados que se enseñan (los dos de la BD + "vencida", que se calcula)
    const ESTADOS = ['pendiente' => 'Pendiente de cobro', 'vencida' => 'Vencida', 'cobrada' => 'Cobrada'];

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

    // ---------------------------------------------------------------------------------------------

    public function estaCobrada(): bool
    {
        return $this->estado == 'cobrada';
    }

    // Vencida = sin cobrar y ya ha pasado el día de vencimiento
    public function estaVencida(): bool
    {
        return $this->estado == 'pendiente' && $this->vencimiento->lt(today());
    }

    // Estado para pintar: "pendiente", "vencida" o "cobrada" (sirve también como clase CSS: estado-vencida...)
    public function estadoVisible(): string
    {
        if ($this->estaVencida()) {
            return 'vencida';
        }
        return $this->estado;
    }

    public function textoEstado(): string
    {
        return self::ESTADOS[$this->estadoVisible()];
    }

    // Días que han pasado desde el vencimiento (solo tiene sentido si está vencida)
    public function diasVencida(): int
    {
        return (int) $this->vencimiento->diffInDays(today());
    }

    public function textoFormaPago(): string
    {
        return self::FORMAS_PAGO[$this->forma_pago] ?? $this->forma_pago;
    }

    // Buscador del listado: por número, cliente, NIF o número del pedido
    public function scopeBuscar($consulta, string $texto)
    {
        if ($texto == '') {
            return $consulta;
        }
        return $consulta->where(function ($q) use ($texto) {
            $q->where('numero', 'like', "%$texto%")
              ->orWhere('cliente_nombre', 'like', "%$texto%")
              ->orWhere('cliente_nif', 'like', "%$texto%")
              ->orWhereHas('pedido', function ($p) use ($texto) {
                  $p->where('numero', 'like', "%$texto%");
              });
        });
    }

    // Filtro de las pestañas: Factura::conEstado('vencida')
    // "pendiente" son las que aún están a tiempo; "vencida", las pendientes con el vencimiento pasado
    public function scopeConEstado($consulta, string $estado)
    {
        $hoy = today()->toDateString();
        if ($estado == 'pendiente') {
            return $consulta->where('estado', 'pendiente')->where('vencimiento', '>=', $hoy);
        }
        if ($estado == 'vencida') {
            return $consulta->where('estado', 'pendiente')->where('vencimiento', '<', $hoy);
        }
        if ($estado == 'cobrada') {
            return $consulta->where('estado', 'cobrada');
        }
        return $consulta;
    }

    // MARCAR COMO COBRADA en esa fecha. Solo si estaba pendiente: el "where estado"
    // va en la misma orden, así no se cobra dos veces si dos personas pulsan a la vez.
    public function cobrar(string $fechaCobro): bool
    {
        $cambiadas = Factura::where('id_factura', $this->id_factura)
            ->where('estado', 'pendiente')
            ->update(['estado' => 'cobrada', 'fecha_cobro' => $fechaCobro]);
        return $cambiadas == 1;
    }

    // DESHACER EL COBRO (por si se marcó por error): vuelve a pendiente
    public function anularCobro(): bool
    {
        $cambiadas = Factura::where('id_factura', $this->id_factura)
            ->where('estado', 'cobrada')
            ->update(['estado' => 'pendiente', 'fecha_cobro' => null]);
        return $cambiadas == 1;
    }
}

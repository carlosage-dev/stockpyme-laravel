<?php

namespace App\Models;

use App\Models\Traits\TieneLineas;
use App\Models\Traits\TieneNumero;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use RuntimeException;

// PEDIDO A PROVEEDOR (pedido de compra): lo que pedimos para reponer el almacén.
// Estados:  borrador -> enviado -> parcial (ha llegado una parte) -> recibido
//           enviado -> cancelado (no ha llegado nada)     parcial -> cerrado (lo que falta ya no se espera)
class PedidoProveedor extends Model
{
    use TieneLineas, TieneNumero;

    const PREFIJO = 'PC';                       // PC-0001/2026 (Pedido de Compra)
    const ESTADOS = ['borrador' => 'Borrador', 'enviado' => 'Enviado', 'parcial' => 'Recibido en parte',
                     'recibido' => 'Recibido', 'cerrado' => 'Cerrado con faltas', 'cancelado' => 'Cancelado'];

    protected $table = 'pedidos_proveedor';
    protected $primaryKey = 'id_pedido_proveedor';
    const CREATED_AT = 'fecha_creacion';
    const UPDATED_AT = null;
    protected $fillable = ['anio', 'secuencia', 'numero', 'fecha', 'estado', 'id_proveedor',
                           'condiciones', 'total', 'id_usuario'];

    protected function casts(): array
    {
        return ['fecha' => 'date', 'fecha_creacion' => 'datetime', 'total' => 'decimal:2'];
    }

    public function lineas()
    {
        return $this->hasMany(LineaPedidoProveedor::class, 'id_pedido_proveedor', 'id_pedido_proveedor')->orderBy('orden');
    }

    public function proveedor()
    {
        return $this->belongsTo(Proveedor::class, 'id_proveedor', 'id_proveedor');
    }

    public function usuario()
    {
        return $this->belongsTo(Usuario::class, 'id_usuario', 'id_usuario');
    }

    // Entradas de stock que se registraron al recibir este pedido
    public function movimientos()
    {
        return $this->hasMany(Movimiento::class, 'id_pedido_proveedor', 'id_pedido_proveedor');
    }

    // ---------------------------------------------------------------------------------------------

    // Mientras es un borrador (no se ha mandado al proveedor) se puede editar y borrar
    public function esBorrador(): bool
    {
        return $this->estado == 'borrador';
    }

    public function sePuedeEditar(): bool
    {
        return $this->esBorrador();
    }

    // Enviado o recibido en parte: todavía tiene que llegar mercancía
    public function esperandoMercancia(): bool
    {
        return $this->estado == 'enviado' || $this->estado == 'parcial';
    }

    // Cancelar: solo si está enviado y no ha llegado nada
    public function puedeCancelarse(): bool
    {
        return $this->estado == 'enviado';
    }

    // Cerrar con faltas: si ha llegado una parte y el resto ya no va a llegar
    public function puedeCerrarse(): bool
    {
        return $this->estado == 'parcial';
    }

    public function textoEstado(): string
    {
        return self::ESTADOS[$this->estado] ?? $this->estado;
    }

    // Unidades que faltan por llegar (las observaciones no cuentan)
    public function unidadesPendientes(): int
    {
        $pendientes = 0;
        foreach ($this->lineas as $linea) {
            if ($linea->tipo == 'producto') {
                $pendientes += $linea->cantidad - $linea->cantidad_recibida;
            }
        }
        return $pendientes;
    }

    // Buscador del listado: por número o por nombre o CIF del proveedor
    // whereHas: pedidos cuyo proveedor cumple la condición
    public function scopeBuscar($consulta, string $texto)
    {
        if ($texto == '') {
            return $consulta;
        }
        return $consulta->where(function ($q) use ($texto) {
            $q->where('numero', 'like', "%$texto%")
              ->orWhereHas('proveedor', function ($p) use ($texto) {
                  $p->where('nombre', 'like', "%$texto%")->orWhere('cif', 'like', "%$texto%");
              });
        });
    }

    // CAMBIAR DE ESTADO (enviar, cancelar, cerrar): solo si sigue en el estado que esperamos.
    // El "where estado = ..." va en la misma orden: si otra persona lo ha cambiado mientras, no se toca.
    //   $pedido->cambiarEstado('borrador', 'enviado') -> true si se ha cambiado
    public function cambiarEstado(string $actual, string $nuevo): bool
    {
        $cambiados = PedidoProveedor::where('id_pedido_proveedor', $this->id_pedido_proveedor)
            ->where('estado', $actual)
            ->update(['estado' => $nuevo]);
        return $cambiados == 1;
    }

    // RECIBIR MERCANCÍA: lo que llega entra en el stock. Todo en una TRANSACCIÓN: o se guarda todo o nada.
    //   $cantidades = [id_linea => unidades que llegan ahora]
    // Por cada línea: suma las unidades al stock (Movimiento::registrar), apunta la entrada con el id
    // del pedido y suma lo recibido. Es lo mismo que servir un pedido de cliente, pero al revés.
    // Devuelve el estado nuevo ("parcial" o "recibido") o null si algo no cuadra
    // (otra persona ha registrado la recepción o ha cambiado el pedido mientras tanto).
    public function recibir(array $cantidades, ?int $idUsuario, string $observaciones): ?string
    {
        try {
            return DB::transaction(function () use ($cantidades, $idUsuario, $observaciones) {
                // Se vuelve a leer el pedido BLOQUEADO y se comprueba que sigue esperando mercancía
                $pedido = PedidoProveedor::lockForUpdate()->find($this->id_pedido_proveedor);
                if (!$pedido || !$pedido->esperandoMercancia()) {
                    throw new RuntimeException('El pedido ya no espera mercancía');
                }

                foreach ($cantidades as $idLinea => $cantidad) {
                    $linea = $pedido->lineas()->where('id_linea', $idLinea)->where('tipo', 'producto')->lockForUpdate()->first();
                    if (!$linea || $cantidad < 1 || $cantidad > $linea->cantidad - $linea->cantidad_recibida) {
                        throw new RuntimeException('Línea no válida');
                    }

                    $haEntrado = Movimiento::registrar($linea->id_producto, 'entrada', $cantidad, $observaciones, $idUsuario,
                                                       ['id_pedido_proveedor' => $pedido->id_pedido_proveedor]);
                    if (!$haEntrado) {
                        throw new RuntimeException('El producto ya no existe');
                    }

                    $linea->increment('cantidad_recibida', $cantidad);
                }

                // Estado nuevo: si no falta nada, recibido; si no, recibido en parte
                $pedido->load('lineas');
                if ($pedido->unidadesPendientes() == 0) {
                    $pedido->update(['estado' => 'recibido']);
                } else {
                    $pedido->update(['estado' => 'parcial']);
                }
                return $pedido->estado;
            });
        } catch (RuntimeException $e) {
            // Al lanzar la excepción dentro de DB::transaction, Laravel deshace todo (rollback)
            return null;
        }
    }
}

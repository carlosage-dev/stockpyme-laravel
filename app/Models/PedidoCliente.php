<?php

namespace App\Models;

use App\Documentos\Calculo;
use App\Models\Traits\TieneLineas;
use App\Models\Traits\TieneNumero;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PedidoCliente extends Model
{
    use TieneLineas, TieneNumero;

    const PREFIJO = 'PED';                      // PED-0001/2026
    // "parcial" se entiende mejor como "Servido en parte"
    const ESTADOS = ['pendiente' => 'Pendiente', 'parcial' => 'Servido en parte', 'servido' => 'Servido', 'cancelado' => 'Cancelado'];

    protected $table = 'pedidos_cliente';
    protected $primaryKey = 'id_pedido_cliente';
    const CREATED_AT = 'fecha_creacion';
    const UPDATED_AT = null;
    protected $fillable = ['anio', 'secuencia', 'numero', 'fecha', 'estado', 'id_presupuesto',
                           'id_cliente', 'cliente_nombre', 'cliente_nif', 'cliente_direccion',
                           'cliente_email', 'cliente_telefono', 'condiciones', 'total', 'id_usuario'];

    protected function casts(): array
    {
        return ['fecha' => 'date', 'fecha_creacion' => 'datetime', 'total' => 'decimal:2'];
    }

    public function lineas()
    {
        return $this->hasMany(LineaPedidoCliente::class, 'id_pedido_cliente', 'id_pedido_cliente')->orderBy('orden');
    }

    public function cliente()
    {
        return $this->belongsTo(Cliente::class, 'id_cliente', 'id_cliente');
    }

    public function presupuesto()
    {
        return $this->belongsTo(Presupuesto::class, 'id_presupuesto', 'id_presupuesto');
    }

    public function usuario()
    {
        return $this->belongsTo(Usuario::class, 'id_usuario', 'id_usuario');
    }

    // Relación 1:1 -> su factura (o null si todavía no se ha facturado)
    public function factura()
    {
        return $this->hasOne(Factura::class, 'id_pedido_cliente', 'id_pedido_cliente');
    }

    // Salidas de stock que se registraron al servir este pedido
    public function movimientos()
    {
        return $this->hasMany(Movimiento::class, 'id_pedido_cliente', 'id_pedido_cliente');
    }

    // ---------------------------------------------------------------------------------------------

    public function vieneDePresupuesto(): bool
    {
        return $this->id_presupuesto != null;
    }

    // Mientras no se haya servido nada, el pedido se puede editar, borrar y cancelar
    // (al servir algo pasa a "parcial" o "servido")
    public function estaPendiente(): bool
    {
        return $this->estado == 'pendiente';
    }

    public function sePuedeEditar(): bool
    {
        return $this->estaPendiente();
    }

    // Se puede servir mientras quede algo por entregar
    public function puedeServirse(): bool
    {
        return $this->estado == 'pendiente' || $this->estado == 'parcial';
    }

    // Se factura cuando está servido entero y todavía no tiene factura
    public function puedeFacturarse(): bool
    {
        return $this->estado == 'servido' && !$this->factura;
    }

    public function textoEstado(): string
    {
        return self::ESTADOS[$this->estado] ?? $this->estado;
    }

    // Unidades de producto que faltan por entregar (las líneas libres no salen del almacén)
    public function unidadesPendientes(): int
    {
        $pendientes = 0;
        foreach ($this->lineas as $linea) {
            if ($linea->tipo == 'producto') {
                $pendientes += $linea->cantidad - $linea->cantidad_servida;
            }
        }
        return (int) $pendientes;
    }

    // Buscador de los listados: por número, nombre del cliente o NIF
    public function scopeBuscar($consulta, string $texto)
    {
        if ($texto == '') {
            return $consulta;
        }
        return $consulta->where(function ($q) use ($texto) {
            $q->where('numero', 'like', "%$texto%")
              ->orWhere('cliente_nombre', 'like', "%$texto%")
              ->orWhere('cliente_nif', 'like', "%$texto%");
        });
    }

    // SERVIR: lo que se entrega sale del stock. Todo en una TRANSACCIÓN: o se guarda todo o nada.
    //   $cantidades = [id_linea => unidades que salen ahora]
    // Por cada línea: saca las unidades del stock (Movimiento::registrar, que no deja el stock en negativo),
    // apunta la salida con el id del pedido y suma lo servido.
    // Devuelve el estado nuevo ("parcial" o "servido") o null si algo no cuadra (otra persona
    // ha gastado el stock o ha servido el pedido mientras tanto).
    public function servir(array $cantidades, ?int $idUsuario, string $observaciones): ?string
    {
        try {
            return DB::transaction(function () use ($cantidades, $idUsuario, $observaciones) {
                // Se vuelve a leer el pedido BLOQUEADO y se comprueba que se puede servir
                $pedido = PedidoCliente::lockForUpdate()->find($this->id_pedido_cliente);
                if (!$pedido || !$pedido->puedeServirse()) {
                    throw new RuntimeException('El pedido ya no se puede servir');
                }

                foreach ($cantidades as $idLinea => $cantidad) {
                    $linea = $pedido->lineas()->where('id_linea', $idLinea)->where('tipo', 'producto')->lockForUpdate()->first();
                    if (!$linea || $cantidad < 1 || $cantidad > $linea->cantidad - $linea->cantidad_servida) {
                        throw new RuntimeException('Línea no válida');
                    }

                    $haSalido = Movimiento::registrar($linea->id_producto, 'salida', $cantidad, $observaciones, $idUsuario,
                                                      ['id_pedido_cliente' => $pedido->id_pedido_cliente]);
                    if (!$haSalido) {
                        throw new RuntimeException('No hay stock suficiente');
                    }

                    $linea->increment('cantidad_servida', $cantidad);
                }

                // Estado nuevo: si a ningún producto le falta nada, está servido; si no, servido en parte
                $pedido->load('lineas');
                $pedido->update(['estado' => $pedido->unidadesPendientes() == 0 ? 'servido' : 'parcial']);
                return $pedido->estado;
            });
        } catch (RuntimeException $e) {
            // Al lanzar la excepción dentro de DB::transaction, Laravel deshace todo (rollback)
            return null;
        }
    }

    // FACTURAR: crea la factura de este pedido. Todo en una TRANSACCIÓN:
    //   1. vuelve a leer el pedido BLOQUEADO y comprueba que está servido y sin factura
    //   2. le da el número FAC-0001/2026 (el año es el de la fecha de la factura)
    //   3. guarda la cabecera: copia del pedido + NIF/dirección (completados si faltaban) + vencimiento y totales
    //   4. copia las líneas del pedido, en el mismo orden
    //   $datos = ['cliente_nif' => ..., 'cliente_direccion' => ..., 'vencimiento' => '2027-01-18', 'forma_pago' => 'transferencia']
    //   La fecha de la factura es hoy. Solo los datos de ejemplo (EjemplosSeeder) traen otra en $datos['fecha'].
    // Devuelve la factura, o null si no se ha podido (otra persona la acaba de crear, por ejemplo).
    public function facturar(array $datos, ?int $idUsuario): ?Factura
    {
        try {
            return DB::transaction(function () use ($datos, $idUsuario) {
                $pedido = PedidoCliente::lockForUpdate()->find($this->id_pedido_cliente);
                if (!$pedido || !$pedido->puedeFacturarse()) {
                    throw new RuntimeException('El pedido no se puede facturar');
                }

                $fecha = today();
                if (isset($datos['fecha'])) {
                    $fecha = Carbon::parse($datos['fecha']);
                }
                [$secuencia, $numero] = Factura::siguienteNumero($fecha->year);
                $totales = Calculo::totales($pedido->lineas);

                $factura = Factura::create([
                    'anio' => $fecha->year,
                    'secuencia' => $secuencia,
                    'numero' => $numero,
                    'fecha' => $fecha->toDateString(),
                    'vencimiento' => $datos['vencimiento'],
                    'forma_pago' => $datos['forma_pago'],
                    'estado' => 'pendiente',
                    'id_pedido_cliente' => $pedido->id_pedido_cliente,
                    'id_cliente' => $pedido->id_cliente,
                    'cliente_nombre' => $pedido->cliente_nombre,
                    'cliente_nif' => $datos['cliente_nif'],
                    'cliente_direccion' => $datos['cliente_direccion'],
                    'cliente_email' => $pedido->cliente_email,
                    'cliente_telefono' => $pedido->cliente_telefono,
                    'condiciones' => $pedido->condiciones,
                    'base' => $totales['base'],
                    'cuota_iva' => $totales['cuota_iva'],
                    'total' => $totales['total'],
                    'id_usuario' => $idUsuario,
                ]);

                foreach ($pedido->lineas as $linea) {
                    $factura->lineas()->create([
                        'orden' => $linea->orden,
                        'tipo' => $linea->tipo,
                        'id_producto' => $linea->id_producto,
                        'codigo' => $linea->codigo,
                        'descripcion' => $linea->descripcion,
                        'cantidad' => $linea->cantidad,
                        'precio_unitario' => $linea->precio_unitario,
                        'descuento' => $linea->descuento,
                        'iva' => $linea->iva,
                    ]);
                }
                return $factura;
            });
        } catch (RuntimeException $e) {
            return null;
        } catch (QueryException $e) {
            // Por ejemplo, si dos personas pulsan a la vez: el UNIQUE de id_pedido_cliente en facturas lo impide
            return null;
        }
    }

    // CANCELAR: solo si está pendiente (no ha salido nada del almacén). No toca el stock.
    // El "where estado = pendiente" va en la misma orden: si alguien lo ha servido mientras, no se cancela.
    public function cancelar(): bool
    {
        $cambiados = PedidoCliente::where('id_pedido_cliente', $this->id_pedido_cliente)
            ->where('estado', 'pendiente')
            ->update(['estado' => 'cancelado']);
        return $cambiados == 1;
    }
}

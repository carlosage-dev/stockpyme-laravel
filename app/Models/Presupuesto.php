<?php

namespace App\Models;

use App\Models\Traits\TieneLineas;
use App\Models\Traits\TieneNumero;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Presupuesto extends Model
{
    use TieneLineas, TieneNumero;

    const PREFIJO = 'PTTO';                     // PTTO-0001/2026
    const ESTADOS = ['borrador' => 'Borrador', 'enviado' => 'Enviado', 'aceptado' => 'Aceptado', 'rechazado' => 'Rechazado'];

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

    // ---------------------------------------------------------------------------------------------

    // Un presupuesto aceptado o rechazado ya no se puede modificar
    public function estaCerrado(): bool
    {
        return $this->estado == 'aceptado' || $this->estado == 'rechazado';
    }

    public function sePuedeEditar(): bool
    {
        return !$this->estaCerrado();
    }

    public function tienePedido(): bool
    {
        return $this->pedido != null;
    }

    // Solo se puede enviar a pedido si está aceptado y todavía no tiene pedido
    // (si se borra su pedido, vuelve a poder enviarse)
    public function sePuedeEnviarAPedido(): bool
    {
        return $this->estado == 'aceptado' && !$this->tienePedido();
    }

    // Fecha hasta la que es válido (fecha + validez en días)
    public function fechaValidez()
    {
        return $this->fecha->copy()->addDays($this->validez_dias);
    }

    // true si sigue esperando respuesta (borrador o enviado) y ya ha pasado su validez
    public function haCaducado(): bool
    {
        return !$this->estaCerrado() && $this->fechaValidez()->lt(today());
    }

    public function textoEstado(): string
    {
        return self::ESTADOS[$this->estado] ?? $this->estado;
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

    // ENVIAR A PEDIDO: crea un pedido nuevo (PED-xxxx) copiando este presupuesto, que tiene que estar ACEPTADO.
    // El presupuesto no se borra: queda enlazado con su pedido (pedidos_cliente.id_presupuesto).
    // Devuelve el pedido nuevo, o null si ya no se puede (alguien lo ha cambiado mientras tanto).
    public function enviarAPedido(?int $idUsuario): ?PedidoCliente
    {
        return DB::transaction(function () use ($idUsuario) {
            // Se vuelve a leer BLOQUEADO (lockForUpdate) y se comprueba otra vez dentro de la transacción
            $presupuesto = Presupuesto::lockForUpdate()->find($this->id_presupuesto);
            if (!$presupuesto || !$presupuesto->sePuedeEnviarAPedido()) {
                return null;
            }

            // El año del número es el de hoy, que es cuando se hace el pedido
            [$secuencia, $numero] = PedidoCliente::siguienteNumero(now()->year);

            // Cabecera: copia del presupuesto + los datos propios del pedido
            $pedido = PedidoCliente::create([
                'anio' => now()->year,
                'secuencia' => $secuencia,
                'numero' => $numero,
                'fecha' => today(),
                'estado' => 'pendiente',
                'id_presupuesto' => $presupuesto->id_presupuesto,
                'id_cliente' => $presupuesto->id_cliente,
                'cliente_nombre' => $presupuesto->cliente_nombre,
                'cliente_nif' => $presupuesto->cliente_nif,
                'cliente_direccion' => $presupuesto->cliente_direccion,
                'cliente_email' => $presupuesto->cliente_email,
                'cliente_telefono' => $presupuesto->cliente_telefono,
                'condiciones' => $presupuesto->condiciones,
                'total' => $presupuesto->total,
                'id_usuario' => $idUsuario,
            ]);

            // Líneas: las mismas, en el mismo orden
            foreach ($presupuesto->lineas as $linea) {
                $pedido->lineas()->create($linea->only(['orden', 'tipo', 'id_producto', 'codigo', 'descripcion',
                                                        'cantidad', 'precio_unitario', 'descuento', 'iva']));
            }

            return $pedido;
        });
    }
}

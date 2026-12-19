<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;

// MODELO: la clase que representa una fila de una tabla (como las entidades de la versión sin framework),
// pero Eloquent ya trae las consultas hechas: Usuario::find(3), Usuario::where('rol', 'admin')->get(), $usuario->save()...
// Usuario extiende de Authenticatable (en vez de Model) porque es con lo que se inicia sesión.
class Usuario extends Authenticatable
{
    use HasFactory;

    protected $table = 'usuarios';
    protected $primaryKey = 'id_usuario';

    // Laravel rellena solo la fecha de alta al crear la fila (no hay columna de "última modificación")
    const CREATED_AT = 'fecha_alta';
    const UPDATED_AT = null;

    // Columnas que se pueden rellenar de golpe con Usuario::create([...])
    protected $fillable = ['nombre', 'email', 'password_hash', 'rol'];

    // El hash nunca sale si el usuario se convierte en array o JSON
    protected $hidden = ['password_hash'];

    // Para el login: la contraseña está en la columna password_hash (Laravel, por defecto, busca "password")
    protected $authPasswordName = 'password_hash';

    // No usamos "Recordarme", así que no hay columna remember_token
    protected $rememberTokenName = '';

    protected function casts(): array
    {
        return ['fecha_alta' => 'datetime'];
    }

    // Usuarios de prueba: los crea UsuariosSeeder y salen en el login en modo demo
    const EMAILS_DEMO = ['admin@stockpyme.test', 'empleado@stockpyme.test'];

    // En la DEMO ONLINE los usuarios de prueba no se pueden cambiar ni borrar:
    // si un visitante les cambiara la contraseña, el siguiente ya no podría entrar
    public function estaProtegidoEnLaDemo(): bool
    {
        return config('app.demo_online') && in_array($this->email, self::EMAILS_DEMO);
    }

    public function esAdmin(): bool
    {
        return $this->rol === 'admin';
    }

    public function textoRol(): string
    {
        return $this->esAdmin() ? 'Administrador' : 'Empleado';
    }

    // Iniciales para el círculo del usuario: "Carlos García" -> "CG", "Ana" -> "A"
    public function iniciales(): string
    {
        $palabras = explode(' ', trim($this->nombre));
        $resultado = mb_substr($palabras[0], 0, 1);
        if (isset($palabras[1])) {
            $resultado .= mb_substr($palabras[1], 0, 1);
        }
        return mb_strtoupper($resultado);
    }
}

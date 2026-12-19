<?php

namespace App\Http\Controllers;

use App\Models\Usuario;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

// GESTIÓN DE USUARIOS (solo administradores: lo asegura el middleware "admin" en routes/web.php)
// Es un "controlador de recurso": index, create, store, edit, update y destroy son las acciones típicas de un CRUD.
class UsuarioController extends Controller
{
    // GET /usuarios -> listado
    public function index()
    {
        // Primero los administradores ('admin' va antes que 'empleado' por orden alfabético) y luego por nombre
        $usuarios = Usuario::orderBy('rol')->orderBy('nombre')->get();

        return view('usuarios.index', compact('usuarios'));
    }

    // GET /usuarios/create -> formulario vacío
    public function create()
    {
        $usuario = new Usuario(['rol' => 'empleado']);    // sin guardar: solo para rellenar el formulario

        return view('usuarios.formulario', compact('usuario'));
    }

    // POST /usuarios -> guardar el nuevo
    public function store(Request $request)
    {
        $datos = $this->validar($request, null);

        Usuario::create([
            'nombre' => $datos['nombre'],
            'email' => $datos['email'],
            'rol' => $datos['rol'],
            'password_hash' => Hash::make($datos['password']),   // se guarda el hash, nunca la contraseña
        ]);

        return redirect()->route('usuarios.index')->with('ok', 'Usuario creado: ya puede iniciar sesión.');
    }

    // GET /usuarios/{usuario}/edit -> formulario con sus datos.
    // "Usuario $usuario": Laravel busca solo el usuario con el id de la URL (si no existe, página 404)
    public function edit(Usuario $usuario)
    {
        if ($usuario->estaProtegidoEnLaDemo()) {
            return $this->protegidoEnLaDemo();
        }
        return view('usuarios.formulario', compact('usuario'));
    }

    // PUT /usuarios/{usuario} -> guardar los cambios
    public function update(Request $request, Usuario $usuario)
    {
        if ($usuario->estaProtegidoEnLaDemo()) {
            return $this->protegidoEnLaDemo();
        }
        $datos = $this->validar($request, $usuario);

        // Nadie se cambia el rol a sí mismo (si se quitara el de administrador, se quedaría fuera de esta pantalla)
        $rolNuevo = $usuario->is($request->user()) ? $usuario->rol : $datos['rol'];

        // Siempre tiene que quedar al menos un administrador
        if ($usuario->esAdmin() && $rolNuevo === 'empleado' && Usuario::where('rol', 'admin')->count() <= 1) {
            return back()->withErrors(['rol' => 'Es el único administrador: no puede pasar a empleado.'])->withInput();
        }

        $usuario->nombre = $datos['nombre'];
        $usuario->email = $datos['email'];
        $usuario->rol = $rolNuevo;
        if (! empty($datos['password'])) {                       // en blanco = se queda la que tenía
            $usuario->password_hash = Hash::make($datos['password']);
        }
        $usuario->save();

        return redirect()->route('usuarios.index')->with('ok', 'Cambios guardados.');
    }

    // GET /usuarios/{usuario}/borrar -> pregunta "¿seguro?" (borrar nunca se hace con un GET)
    public function confirmarBorrado(Request $request, Usuario $usuario)
    {
        $error = $this->motivoParaNoBorrar($request, $usuario);
        if ($error) {
            return redirect()->route('usuarios.index')->withErrors(['usuario' => $error]);
        }

        return view('usuarios.borrar', compact('usuario'));
    }

    // DELETE /usuarios/{usuario} -> borrar
    public function destroy(Request $request, Usuario $usuario)
    {
        $error = $this->motivoParaNoBorrar($request, $usuario);
        if ($error) {
            return redirect()->route('usuarios.index')->withErrors(['usuario' => $error]);
        }

        // Lo que hizo (movimientos, presupuestos...) no se borra: su id_usuario pasa a NULL (ON DELETE SET NULL)
        $usuario->delete();

        return redirect()->route('usuarios.index')->with('ok', 'Usuario borrado: ya no puede iniciar sesión.');
    }

    // ---------------------------------------------------------------------
    // VALIDACIÓN (la usan store y update). Si algo falla, Laravel vuelve solo al formulario
    // con los errores y lo que se había escrito. $usuario = null cuando es uno nuevo.
    private function validar(Request $request, ?Usuario $usuario): array
    {
        // Antes de validar: el email siempre en minúsculas
        $request->merge(['email' => mb_strtolower((string) $request->input('email'))]);

        $esNuevo = ($usuario === null);
        $esUnoMismo = ! $esNuevo && $usuario->is($request->user());

        return $request->validate([
            'nombre' => 'required|string|max:100',
            // unique: que no lo tenga otro usuario (al editar, sin contarse a sí mismo)
            'email' => ['required', 'email', 'max:150',
                        Rule::unique('usuarios', 'email')->ignore($usuario?->id_usuario, 'id_usuario')],
            // Si se edita a sí mismo, el formulario no enseña el rol
            'rol' => [$esUnoMismo ? 'nullable' : 'required', Rule::in(['admin', 'empleado'])],
            // Contraseña: obligatoria al crear; al editar solo si se quiere cambiar.
            // "confirmed" = tiene que coincidir con el campo password_confirmation
            'password' => [$esNuevo ? 'required' : 'nullable', 'string', 'min:8', 'confirmed'],
        ]);
    }

    private function motivoParaNoBorrar(Request $request, Usuario $usuario): ?string
    {
        if ($usuario->estaProtegidoEnLaDemo()) {
            return 'En la demo los usuarios de prueba no se pueden borrar. Crea uno nuevo y prueba con él.';
        }
        if ($usuario->is($request->user())) {
            return 'No puedes borrarte a ti mismo.';
        }
        if ($usuario->esAdmin() && Usuario::where('rol', 'admin')->count() <= 1) {
            return 'Es el único administrador: no se puede borrar.';
        }
        return null;
    }

    private function protegidoEnLaDemo()
    {
        return redirect()->route('usuarios.index')
            ->withErrors(['usuario' => 'En la demo los usuarios de prueba no se pueden cambiar. Crea uno nuevo y prueba con él.']);
    }
}

<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;

// INICIAR Y CERRAR SESIÓN
// Laravel ya trae lo difícil: Auth::attempt() busca el usuario y comprueba la contraseña con password_verify,
// y la sesión, el token CSRF y regenerar el id de sesión vienen de serie.
class LoginController extends Controller
{
    // GET /login -> el formulario
    public function mostrar()
    {
        return view('auth.login');
    }

    // POST /login -> comprobar email y contraseña
    public function entrar(Request $request)
    {
        // 1. VALIDAR: si algo falla, Laravel vuelve solo al formulario con los errores
        $datos = $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);
        $datos['email'] = mb_strtolower(trim($datos['email']));   // los emails se guardan en minúsculas

        // 2. FRENO contra quien prueba contraseñas: como mucho 5 FALLOS por minuto
        //    para ese email desde ese ordenador. Los logins correctos no cuentan.
        $clave = 'login|' . $datos['email'] . '|' . $request->ip();
        if (RateLimiter::tooManyAttempts($clave, 5)) {
            return back()
                ->withErrors(['email' => __('auth.throttle', ['seconds' => RateLimiter::availableIn($clave)])])
                ->onlyInput('email');
        }

        // 3. COMPROBAR: ¿existe ese email y la contraseña coincide con su hash?
        if (Auth::attempt($datos)) {
            RateLimiter::clear($clave);                            // ha entrado: se olvidan sus fallos
            $request->session()->regenerate();                     // id de sesión nuevo (evita robos de sesión)
            return redirect()->intended(route('inicio'));          // a donde quería ir, o al inicio
        }

        // 4. NO COINCIDE: se apunta el fallo (se olvida a los 60 segundos)
        //    y vuelve al formulario con el error y el email que había escrito
        RateLimiter::hit($clave, 60);
        return back()
            ->withErrors(['email' => __('auth.failed')])
            ->onlyInput('email');
    }

    // POST /logout -> cerrar sesión
    public function salir(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();       // borra los datos de la sesión
        $request->session()->regenerateToken();  // token CSRF nuevo
        return redirect()->route('login');
    }
}

<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

// MIDDLEWARE: código que se ejecuta ANTES del controlador.
// Este deja pasar solo a los administradores; a un empleado le responde 403 (prohibido),
// aunque haya escrito la dirección a mano. Se pone en las rutas con ->middleware('admin').
class SoloAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()->esAdmin()) {
            abort(403, 'Esta parte solo la puede usar un administrador.');
        }

        return $next($request);
    }
}

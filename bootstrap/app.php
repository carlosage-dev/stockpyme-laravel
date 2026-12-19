<?php

use App\Http\Middleware\SoloAdmin;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Nombre corto para usarlo en las rutas: ->middleware('admin')
        $middleware->alias(['admin' => SoloAdmin::class]);
        // A dónde va quien entra en /login teniendo ya la sesión iniciada
        $middleware->redirectUsersTo('/');
        // Fiarse del PROXY que hay delante (en la demo online, el de Render): Render recibe la visita
        // por https y nos la pasa por http. Con esto Laravel sabe que la página va por https y crea
        // los enlaces con https (si no, el navegador bloquea el CSS y la página sale sin estilos)
        $middleware->trustProxies(at: '*');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Los errores salen como JSON solo si quien pregunta lo pide (aquí no hay API: casi nunca)
        $exceptions->shouldRenderJsonWhen(function (Request $request) {
            return $request->is('api/*') || $request->expectsJson();
        });
    })->create();

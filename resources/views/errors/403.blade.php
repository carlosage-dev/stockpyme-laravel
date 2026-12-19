{{-- 403 = prohibido. $exception->getMessage() es el texto de abort(403, '...') --}}
@include('errors.plantilla', [
    'titulo' => 'No tienes permiso',
    'mensaje' => $exception->getMessage() ?: 'No tienes permiso para entrar aquí.',
])

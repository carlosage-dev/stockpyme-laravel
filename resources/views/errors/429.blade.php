{{-- 429 = demasiadas peticiones seguidas (por ejemplo, muchos intentos de login en un minuto) --}}
@include('errors.plantilla', [
    'titulo' => 'Demasiados intentos',
    'mensaje' => 'Has hecho demasiados intentos seguidos. Espera un minuto y vuelve a probar.',
])

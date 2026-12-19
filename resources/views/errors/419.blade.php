{{-- 419 = el token CSRF del formulario ha caducado (la página llevaba mucho rato abierta) --}}
@include('errors.plantilla', [
    'titulo' => 'La página ha caducado',
    'mensaje' => 'Ha pasado demasiado tiempo desde que abriste el formulario. Vuelve atrás, recarga la página y prueba otra vez.',
])

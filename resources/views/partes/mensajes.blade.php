{{--
    AVISOS de la página. Se incluye en cada vista con @include('partes.mensajes')
    - session('ok'): mensaje que deja el controlador al redirigir:  redirect()->...->with('ok', 'Guardado')
    - $errors: los fallos de la validación ($request->validate) que Laravel trae de vuelta al formulario
--}}
@if (session('ok'))
    <div class="ok"><x-icono nombre="check" /> {{ session('ok') }}</div>
@endif

@if ($errors->any())
    <div class="error {{ $estrecho ?? false ? 'panel-estrecho' : '' }}">
        <x-icono nombre="alerta" />
        <ul>
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

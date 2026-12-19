{{-- PASOS DEL IMPORTADOR (1 Subir archivo, 2 Asignar columnas, 3 Revisar datos, 4 Guardar).
     Se incluye así: @include('partes.pasos-importar', ['pasoActual' => 2]) --}}
@php
    $pasos = [1 => 'Subir archivo', 2 => 'Asignar columnas', 3 => 'Revisar datos', 4 => 'Guardar'];
@endphp
<nav class="pasos" aria-label="Pasos de la importación">
    @foreach ($pasos as $numero => $texto)
        @if ($numero > 1)
            {{-- Raya entre pasos: azul si ya hemos llegado a este paso --}}
            <span class="pasos-raya {{ $numero <= $pasoActual ? 'hecha' : '' }}"></span>
        @endif
        @if ($numero < $pasoActual)
            <span class="pasos-item hecho"><span class="pasos-circulo"><x-icono nombre="check" :tam="16" /></span> {{ $texto }}</span>
        @elseif ($numero == $pasoActual)
            <span class="pasos-item actual" aria-current="step"><span class="pasos-circulo">{{ $numero }}</span> {{ $texto }}</span>
        @else
            <span class="pasos-item"><span class="pasos-circulo">{{ $numero }}</span> {{ $texto }}</span>
        @endif
    @endforeach
</nav>

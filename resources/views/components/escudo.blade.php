{{-- Escudo configurable (INSTITUCION_LOGO, relativo a public/). Sin valor o sin archivo se muestra el slot. --}}
@php
    $ruta = ltrim((string) config('sge.institucion_logo'), '/');
    $nombre = \App\Models\Institucion::actual()->nombre ?: config('app.name');
@endphp
@if ($ruta !== '' && is_file(public_path($ruta)))
    <img src="{{ asset($ruta) }}" alt="Escudo de {{ $nombre }}" {{ $attributes->class('shrink-0 object-contain') }}>
@else
    {{ $slot }}
@endif

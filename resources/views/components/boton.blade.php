@props(['tipo' => 'primario', 'href' => null])
@php
    $clases = 'inline-flex items-center justify-center gap-2 rounded-md px-4 py-2 text-sm font-semibold focus:outline-none focus-visible:ring-3 focus-visible:ring-marca-700 focus-visible:ring-offset-2 disabled:opacity-50 '.match ($tipo) {
        'secundario' => 'border border-control bg-white text-marca-700 hover:bg-marca-50',
        'peligro' => 'bg-escudo-rojo text-white hover:bg-red-800',
        default => 'bg-marca-700 text-white hover:bg-marca-800',
    };
@endphp
@if ($href)
    <a href="{{ $href }}" {{ $attributes->class($clases) }}>{{ $slot }}</a>
@else
    <button {{ $attributes->merge(['type' => 'submit'])->class($clases) }}>{{ $slot }}</button>
@endif

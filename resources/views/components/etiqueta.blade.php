@props(['tipo' => 'neutro'])
@php
    $clases = match ($tipo) {
        'exito' => 'bg-green-100 text-green-800',
        'aviso' => 'bg-amber-100 text-amber-800',
        'error' => 'bg-red-100 text-red-800',
        'info' => 'bg-marca-100 text-marca-800',
        default => 'bg-slate-100 text-slate-700',
    };
@endphp
<span {{ $attributes->class(['inline-flex items-center rounded px-2.5 py-0.5 text-sm font-semibold', $clases]) }}>{{ $slot }}</span>

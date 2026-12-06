@props(['href' => null, 'icono' => null, 'titulo' => null])
@php($etiqueta = $href ? 'a' : 'div')
<{{ $etiqueta }} @if ($href) href="{{ $href }}" @endif {{ $attributes->class(['block rounded-lg border border-slate-200 bg-white p-4', 'border-l-4 border-l-marca-700' => $href, 'transition hover:bg-marca-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-marca-500' => $href]) }}>
    @if ($icono || $titulo)
        <div class="flex items-center gap-3">
            @if ($icono)
                <span class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-marca-50 text-marca-700"><x-icono :nombre="$icono" class="size-6" /></span>
            @endif
            @if ($titulo)
                <span class="font-semibold text-slate-900" data-tarjeta-titulo>{{ $titulo }}</span>
            @endif
        </div>
    @endif
    @if (! $slot->isEmpty())
        <div @class(['mt-2' => $icono || $titulo, 'text-sm text-slate-600'])>{{ $slot }}</div>
    @endif
</{{ $etiqueta }}>

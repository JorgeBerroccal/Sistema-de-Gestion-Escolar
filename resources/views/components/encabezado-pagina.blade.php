@props(['titulo', 'contexto' => null])
<div {{ $attributes->class('mb-5 flex flex-wrap items-end justify-between gap-3 border-b-2 border-tinta pb-3') }}>
    <div class="min-w-0">
        <h1 class="text-2xl font-semibold">{{ $titulo }}</h1>
        @if ($contexto)<p class="mt-1 text-slate-600">{{ $contexto }}</p>@endif
    </div>
    @if (! $slot->isEmpty())<div class="flex flex-wrap gap-2">{{ $slot }}</div>@endif
</div>

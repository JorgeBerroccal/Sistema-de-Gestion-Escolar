<div>
    <x-encabezado-pagina titulo="Mis notas" />

    @if ($aviso)
        <x-alerta tipo="aviso" class="mb-4">{{ $aviso }}</x-alerta>
    @endif

    @if ($hijos->isEmpty())
        <x-alerta tipo="aviso" data-sin-vinculo>{{ $avisoSinVinculo }}</x-alerta>
    @else
        <div class="mb-4 flex flex-wrap items-center gap-4">
            @if ($hijos->count() > 1)
                <div>
                    <label for="hijo" class="mr-2 text-sm font-medium">Estudiante</label>
                    <select id="hijo" wire:model.live="hijo" class="max-w-full rounded-md border px-3 py-2">
                        @foreach ($hijos as $h) <option value="{{ $h->id }}">{{ $h->nombre_completo }}</option> @endforeach
                    </select>
                </div>
            @else
                <p class="font-medium">{{ $alumnoActual->nombre_completo }}</p>
            @endif

            @if ($periodos->isNotEmpty())
                <div>
                    <label for="periodo" class="mr-2 text-sm font-medium">Periodo</label>
                    <select id="periodo" wire:model.live="periodo" class="max-w-full rounded-md border px-3 py-2">
                        @foreach ($periodos as $p) <option value="{{ $p->id }}">{{ $p->anio->nombre }} · {{ $p->nombre }}</option> @endforeach
                        <option value="anual">Anual</option>
                    </select>
                </div>
            @endif
        </div>

        @if ($periodos->isEmpty())
            <p class="rounded bg-white p-4 text-gray-500 shadow">Aún no hay periodos publicados para este alumno.</p>
        @elseif ($anual)
            <x-tabla>
                <thead><tr><th class="p-2">Curso</th><th class="p-2">Promedio anual</th></tr></thead>
                <tbody>
                    @foreach ($anual['cursos'] as $fila)
                        <tr class="border-t"><td class="p-2">{{ $fila['curso']->nombre }}</td><td class="p-2">{{ $fila['etiqueta'] ?? 'sin notas' }}</td></tr>
                    @endforeach
                    <tr class="border-t bg-gray-50 font-medium"><td class="p-2">Promedio general</td><td class="p-2">{{ $anual['etiqueta'] ?? 'sin notas' }}</td></tr>
                </tbody>
            </x-tabla>
            @if ($hayBoleta)
                <p class="mt-4"><a href="{{ route('boletas.descargar', [$alumnoActual->id, 'anual']) }}" class="underline">Descargar boleta anual</a></p>
            @endif
        @elseif ($datos)
            <p class="mb-2 text-sm text-gray-600">{{ $datos['seccion']->etiqueta }} · {{ $datos['periodo']->nombre }}</p>
            @foreach ($datos['cursos'] as $fila)
                <section class="mb-4 rounded-lg border border-slate-200 bg-white p-4" wire:key="curso-{{ $fila['curso']->id }}">
                    <h2 class="mb-2 text-lg font-semibold">{{ $fila['curso']->nombre }}</h2>
                    @if ($fila['criterios']->isEmpty())
                        <p class="text-gray-500">sin notas</p>
                    @else
                        <div class="tabla">
                        <table class="w-full text-left text-sm">
                            <thead><tr><th class="px-2 py-1.5">Criterio</th><th class="px-2 py-1.5">Peso</th><th class="px-2 py-1.5">Nota</th></tr></thead>
                            <tbody>
                                @foreach ($fila['criterios'] as $d)
                                    <tr class="border-t"><td class="px-2 py-1.5">{{ $d['criterio']->nombre }}</td><td class="px-2 py-1.5">{{ \App\Support\Formato::recortado($d['criterio']->peso) }} %</td><td class="px-2 py-1.5">{{ $d['nota'] ? \App\Support\Formato::recortado($d['nota']->valor) : '—' }}</td></tr>
                                @endforeach
                            </tbody>
                        </table>
                        </div>
                        <p class="mt-3 text-right font-titulo text-lg font-semibold">Promedio del periodo: {{ $fila['etiqueta'] ?? 'sin notas' }}</p>
                    @endif
                </section>
            @endforeach
            <p class="rounded-lg bg-tinta px-4 py-3 font-titulo text-xl font-semibold text-white">Promedio general del periodo: {{ $datos['etiqueta'] ?? 'sin notas' }}</p>
            @if ($hayBoleta)
                <p class="mt-4">
                    <a href="{{ route('boletas.descargar', [$alumnoActual->id, $datos['periodo']->id]) }}" class="mr-4 font-semibold text-marca-700 underline">Descargar boleta</a>
                    <a href="{{ route('boletas.descargar', [$alumnoActual->id, 'anual']) }}" class="underline">Descargar boleta anual</a>
                </p>
            @endif
        @endif
    @endif
</div>

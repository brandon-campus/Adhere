<x-layouts.paciente :titulo="__('Tu adherencia')" pestana="inicio">
    <div class="px-5 pt-6 lg:px-0 lg:pt-10">
        <a href="{{ route('paciente.inicio') }}" wire:navigate class="btn-texto -ml-2"><x-lucide-arrow-left class="size-5" aria-hidden="true" />{{ __('Inicio') }}</a>
        <h1 class="mt-1 text-2xl font-bold lg:text-3xl">{{ __('Tu adherencia') }}</h1>
        <p class="text-muted">{{ __('Porcentaje de tomas registradas como tomadas.') }}</p>
    </div>

    <div class="mt-5 space-y-4 px-5 pb-6 lg:mt-6 lg:grid lg:grid-cols-2 lg:items-start lg:gap-6 lg:space-y-0 lg:px-0">
        <section class="card p-5" aria-labelledby="t-meses">
            <h2 id="t-meses" class="font-sans text-base font-bold">{{ __('Últimos 6 meses') }}</h2>
            <div class="mt-4 flex h-48 items-end gap-2 lg:h-64 lg:gap-4" aria-hidden="true">
                @foreach ($meses as $mes)
                    <div class="flex h-full flex-1 flex-col items-center justify-end gap-1">
                        <span class="tnum text-sm font-semibold text-navy">{{ $mes['porcentaje'] === null ? '—' : $mes['porcentaje'].'%' }}</span>
                        <div class="w-full rounded-t-md {{ $loop->last ? 'bg-salud-600' : 'bg-navy/70' }}" style="height: {{ $mes['porcentaje'] ?? 0 }}%"></div>
                        <span class="text-sm text-muted capitalize">{{ rtrim($mes['etiqueta'], '.') }}</span>
                    </div>
                @endforeach
            </div>
            <table class="sr-only">
                <caption>{{ __('Adherencia por mes') }}</caption>
                @foreach ($meses as $mes)
                    <tr><td>{{ $mes['etiqueta'] }}</td><td>{{ $mes['porcentaje'] === null ? __('Sin datos') : $mes['porcentaje'].'%' }}</td></tr>
                @endforeach
            </table>
        </section>

        <section class="card p-5" aria-labelledby="t-meds">
            <h2 id="t-meds" class="font-sans text-base font-bold">{{ __('Este mes, por medicamento') }}</h2>
            <ul class="mt-3 space-y-4">
                @foreach ($medicamentos as $fila)
                    <li>
                        <div class="flex justify-between"><span class="font-semibold text-navy">{{ $fila['tratamiento']->farmaco->nombre_comercial }}</span><span class="tnum font-semibold">{{ $fila['porcentaje'] === null ? '—' : $fila['porcentaje'].'%' }}</span></div>
                        <div class="mt-1.5 h-2 rounded-full bg-borde"><div class="h-2 rounded-full bg-salud-600" style="width: {{ $fila['porcentaje'] ?? 0 }}%"></div></div>
                        <p class="mt-1 text-sm text-muted">{{ __(':tomadas de :total tomas', ['tomadas' => $fila['tomadas'], 'total' => $fila['total']]) }}</p>
                    </li>
                @endforeach
            </ul>
        </section>
    </div>
</x-layouts.paciente>

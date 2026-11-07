<x-layouts.clinico :titulo="__('Pacientes activos')" activa="pacientes">
    @php
        $criticos = $filas->where('estado', \App\Enums\NivelAdherencia::Critica)->count();
        $tendencias = [
            'mejora' => ['texto' => __('Mejora'), 'clase' => 'text-[#1E7A3F]'],
            'estable' => ['texto' => __('Estable'), 'clase' => 'text-muted'],
            'empeora' => ['texto' => __('Empeora'), 'clase' => 'text-[#B42318]'],
        ];
    @endphp

    <header>
        <h1 class="text-3xl font-bold tracking-tight">{{ __('Pacientes activos') }}</h1>
        <p class="mt-1 text-muted">
            {{ trans_choice(':count paciente|:count pacientes', $filas->count()) }}
            @if ($criticos > 0)
                · <span class="tnum font-semibold text-[#B42318]">{{ trans_choice(':count en estado crítico|:count en estado crítico', $criticos) }}</span>
            @endif
        </p>
    </header>

    <div class="card mt-6 overflow-x-auto">
        <table class="tabla-clinica w-full">
            <thead class="bg-[#F8FAFD]">
                <tr>
                    <th scope="col" class="w-44">{{ __('Código') }}</th>
                    <th scope="col">{{ __('Tratamiento') }}</th>
                    <th scope="col">{{ __('Adherencia por medicamento') }}</th>
                    <th scope="col" class="w-32">{{ __('Tendencia') }}</th>
                    <th scope="col" class="w-32">{{ __('Estado') }}</th>
                    <th scope="col" class="w-44">{{ __('Última toma') }}</th>
                    <th scope="col" class="w-20 text-right">{{ __('Notas') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($filas as $fila)
                    @php $paciente = $fila['paciente']; @endphp
                    <tr>
                        <td>
                            <span class="codigo-paciente block text-navy">{{ $paciente->codigo }}</span>
                            <span class="block text-xs font-semibold tracking-wide text-muted uppercase">{{ $paciente->enfermedades->map->nombre->join(', ') }}</span>
                        </td>
                        <td>
                            <ul class="space-y-1">
                                @foreach ($fila['medicamentos'] as $medicamento)
                                    @php $tratamiento = $medicamento['tratamiento']; @endphp
                                    <li class="leading-snug">
                                        <span class="font-medium">{{ $tratamiento->farmaco->nombre_comercial }}</span>
                                        <span class="text-muted">{{ $tratamiento->farmaco->concentracion }}</span>
                                        @if ($tratamiento->pautaVigente)
                                            <span class="block text-sm text-muted">{{ trans_choice(':count vez al día|:count veces al día', count($tratamiento->pautaVigente->horas)) }}</span>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        </td>
                        <td>
                            <ul class="space-y-1.5">
                                @foreach ($fila['medicamentos'] as $medicamento)
                                    <li class="flex items-center gap-2">
                                        <x-clinico.semaforo :nivel="$medicamento['nivel']" />
                                        <span class="tnum w-10 text-right font-semibold">{{ $medicamento['porcentaje'] === null ? '—' : $medicamento['porcentaje'].'%' }}</span>
                                        <span class="text-muted">{{ $medicamento['tratamiento']->farmaco->nombre_comercial }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </td>
                        <td>
                            <span class="flex items-center gap-1.5 font-semibold {{ $tendencias[$fila['tendencia']]['clase'] }}">
                                @switch($fila['tendencia'])
                                    @case('mejora') <x-lucide-trending-up class="size-4" aria-hidden="true" /> @break
                                    @case('empeora') <x-lucide-trending-down class="size-4" aria-hidden="true" /> @break
                                    @default <x-lucide-minus class="size-4" aria-hidden="true" />
                                @endswitch
                                {{ $tendencias[$fila['tendencia']]['texto'] }}
                            </span>
                        </td>
                        <td><x-clinico.estado :nivel="$fila['estado']" /></td>
                        <td>
                            @if ($fila['ultima_toma'])
                                {{ \Illuminate\Support\Carbon::parse($fila['ultima_toma'])->calendar() }}
                            @else
                                <span class="text-muted">{{ __('Sin registros') }}</span>
                            @endif
                        </td>
                        <td class="tnum text-right">{{ $fila['notas'] ?: '—' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="py-10 text-center text-muted">{{ __('No tienes pacientes activos.') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <p class="mt-3 text-sm text-muted">
        {{ __('Adherencia de los últimos :dias días. Buena ≥ :buena % · Mejorable :mejorable–:mejorableMax % · Crítica < :mejorable %.', [
            'dias' => $periodoDias, 'buena' => $umbralBuena, 'mejorable' => $umbralMejorable, 'mejorableMax' => $umbralBuena - 1,
        ]) }}
    </p>
</x-layouts.clinico>

<x-layouts.clinico :titulo="__('Pacientes activos')" activa="pacientes">
    @php
        $criticos = $filas->where('estado', \App\Enums\NivelAdherencia::Critica)->count();
        $tendencias = [
            'mejora' => ['texto' => __('Mejora'), 'clase' => 'text-[#3F7D1A]', 'icono' => 'arrow-up-right'],
            'estable' => ['texto' => __('Estable'), 'clase' => 'text-[#475569]', 'icono' => 'minus'],
            'empeora' => ['texto' => __('Empeora'), 'clase' => 'text-[#C8102E]', 'icono' => 'arrow-down-right'],
        ];
        $filtros = [
            '' => [__('Todos'), null],
            'buena' => [__('Óptima'), 'bg-[#8BC34A]'],
            'mejorable' => [__('Moderada'), 'bg-[#FF8A00]'],
            'critica' => [__('Baja'), 'bg-[#FF3341]'],
        ];
        $datosFiltro = $filas->mapWithKeys(fn ($f) => [$f['paciente']->codigo => [
            'estado' => $f['estado']->value,
            'patologias' => $f['paciente']->enfermedades->pluck('id'),
            'tratamientos' => $f['medicamentos']->map(fn ($m) => $m['tratamiento']->farmaco->nombre_comercial.' '.$m['tratamiento']->farmaco->principio_activo)->join(' '),
        ]]);
    @endphp

    <div class="overflow-hidden rounded-[1.75rem] bg-white shadow-card" x-data="listadoPacientes(@js($datosFiltro))">
        {{-- Buscador --}}
        <div class="border-b border-[#E3E9F1] px-9 py-6">
            <label for="buscar" class="sr-only">{{ __('Buscar por ID, tratamiento o nombre local') }}</label>
            <div class="relative w-full max-w-lg">
                <x-lucide-search class="pointer-events-none absolute top-1/2 left-4 size-[18px] -translate-y-1/2 text-[#64748B]" aria-hidden="true" />
                <input id="buscar" type="search" x-model="busqueda" autocomplete="off"
                       class="h-12 w-full rounded-xl bg-[#F0F4F9] pr-4 pl-11 text-[17px] text-texto placeholder:text-[#64748B] focus:ring-2 focus:ring-navy/20 focus:outline-none"
                       placeholder="{{ __('Buscar por ID, tratamiento o nombre local...') }}">
            </div>
        </div>

        <div class="px-9 pt-9 pb-9">
            <h1 class="font-display text-4xl leading-tight font-bold tracking-tight text-[#0B1220]">{{ __('Pacientes activos') }}</h1>
            <p class="mt-1.5 text-lg text-[#334155]">
                <span class="font-semibold text-[#0B1220] tnum">{{ $filas->count() }}</span> {{ trans_choice('paciente|pacientes', $filas->count()) }}
                @if ($criticos > 0)
                    · <span class="font-semibold text-[#E0101E] tnum">{{ $criticos }}</span> {{ __('en adherencia baja') }}
                @endif
            </p>

            {{-- Filtros --}}
            <div class="mt-5 flex flex-wrap items-center justify-between gap-4">
                <label class="relative inline-flex h-11 items-center rounded-xl border border-[#D5DCE6] bg-white pr-10 pl-4 text-base">
                    <span class="text-[#64748B]">{{ __('Patología:') }}</span>
                    <select x-model="patologia" class="absolute inset-0 cursor-pointer opacity-0" aria-label="{{ __('Filtrar por patología') }}">
                        <option value="">{{ __('Todas') }}</option>
                        @foreach ($enfermedades as $enfermedad)
                            <option value="{{ $enfermedad->id }}">{{ $enfermedad->nombre }}</option>
                        @endforeach
                    </select>
                    <span class="ml-2 font-semibold text-[#0B1220]" x-text="patologia ? $el.parentElement.querySelector(`option[value='${patologia}']`)?.textContent : @js(__('Todas'))">{{ __('Todas') }}</span>
                    <x-lucide-chevron-down class="pointer-events-none absolute right-3.5 size-4 text-[#334155]" aria-hidden="true" />
                </label>

                <div class="flex flex-wrap gap-2.5" role="radiogroup" aria-label="{{ __('Filtrar por adherencia') }}">
                    @foreach ($filtros as $valor => [$texto, $punto])
                        <button type="button" role="radio" :aria-checked="estado === @js($valor)" @click="estado = @js($valor)"
                                class="flex h-10 items-center gap-2 rounded-full px-4 text-base font-semibold transition"
                                :class="estado === @js($valor) ? 'bg-[#163A63] text-white shadow-card' : 'bg-[#F0F4F9] text-[#0B1220] hover:bg-[#E3E9F1]'">
                            @if ($punto)<span class="size-2 rounded-full {{ $punto }}" aria-hidden="true"></span>@endif{{ $texto }}
                        </button>
                    @endforeach
                </div>
            </div>

            {{-- Tabla --}}
            <div class="mt-7 overflow-x-auto rounded-[1.25rem] border border-[#E3E9F1]">
                <table class="w-full">
                    <thead class="bg-[#F7F9FC]">
                        <tr class="text-left text-sm font-bold tracking-[0.06em] whitespace-nowrap text-[#475569] uppercase">
                            <th scope="col" class="h-14 px-6">{{ __('ID / Nombre') }}</th>
                            <th scope="col" class="px-6">{{ __('Nº fármacos') }}</th>
                            <th scope="col" class="px-6">{{ __('Adherencia') }}</th>
                            <th scope="col" class="px-6">{{ __('Tendencia') }}</th>
                            <th scope="col" class="px-6 text-center">{{ __('Barreras detectadas') }}</th>
                            <th scope="col" class="px-6">{{ __('Fase') }}</th>
                            <th scope="col" class="px-6 text-center">{{ __('Check paciente') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($filas as $fila)
                            @php
                                $paciente = $fila['paciente'];
                                $url = route('clinico.pacientes.show', $paciente);
                                $tendencia = $tendencias[$fila['tendencia']];
                            @endphp
                            <tr x-show="visible(@js($paciente->codigo))" class="cursor-pointer border-t border-[#E3E9F1] transition hover:bg-[#FAFCFE]" @click="window.location = @js($url)">
                                <td class="px-6 py-6 align-middle" x-data="nombreLocal(@js($paciente->codigo))">
                                    <div class="flex items-center gap-2">
                                        {{-- Nombre anotado solo en este navegador, con el código debajo; el ojo lo oculta y deja solo el código --}}
                                        <a href="{{ $url }}" class="text-base font-bold text-[#0B1220] hover:underline" :class="mostrarNombre || 'font-mono'" @click.stop
                                           x-text="mostrarNombre ? nombre : @js($paciente->codigo)">{{ $paciente->codigo }}</a>
                                        <button type="button" x-show="nombre && !editando" x-cloak class="flex size-7 items-center justify-center rounded-full text-[#64748B] hover:bg-fondo hover:text-navy"
                                                @click.stop="alternar()" :aria-pressed="visible" aria-label="{{ __('Mostrar u ocultar el nombre') }}">
                                            <x-lucide-eye class="size-[18px]" x-show="!visible" aria-hidden="true" />
                                            <x-lucide-eye-off class="size-[18px]" x-show="visible" x-cloak aria-hidden="true" />
                                        </button>
                                    </div>
                                    <span x-show="mostrarNombre" x-cloak class="block font-mono text-sm text-[#475569]">{{ $paciente->codigo }}</span>
                                    <button type="button" x-show="!nombre && !editando" x-cloak class="inline-flex items-center gap-1 text-sm font-semibold text-navy hover:underline" @click.stop="alternar()">
                                        <x-lucide-plus class="size-3.5" aria-hidden="true" />{{ __('Añadir nombre') }}
                                    </button>
                                    <span class="mt-1 block text-sm font-bold tracking-wide text-[#475569] uppercase">{{ $paciente->enfermedades->map->nombre->join(', ') }}</span>
                                    <form x-show="visible && editando" x-cloak class="mt-1 flex gap-1" @click.stop @submit.prevent="guardar()">
                                        <label class="sr-only" for="nombre-{{ $paciente->codigo }}">{{ __('Nombre (solo en este navegador)') }}</label>
                                        <input id="nombre-{{ $paciente->codigo }}" x-model="nombre" class="campo min-h-8 px-2 text-sm" placeholder="{{ __('Solo en este navegador') }}">
                                        <button type="submit" class="rounded-lg border border-borde px-2.5 text-sm font-semibold text-navy">{{ __('OK') }}</button>
                                    </form>
                                </td>
                                <td class="px-6 py-6">
                                    <span class="flex items-center gap-3 text-[22px] font-bold text-[#0B1220] tnum">
                                        {{ $fila['medicamentos']->count() }}
                                        {{-- Cápsula --}}
                                        <svg viewBox="0 0 24 40" class="h-7 w-[17px] text-[#64748B]" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true">
                                            <rect x="2" y="2" width="20" height="36" rx="10"/><path d="M2 20h20"/>
                                        </svg>
                                    </span>
                                </td>
                                <td class="px-6 py-6">
                                    <ul class="flex flex-wrap gap-2.5">
                                        @foreach ($fila['medicamentos'] as $medicamento)
                                            @php $descripcion = $medicamento['tratamiento']->nombreConDosis().': '.($medicamento['porcentaje'] === null ? __('sin datos') : $medicamento['porcentaje'].' %').' ('.$medicamento['nivel']->etiqueta().')'; @endphp
                                            <li>
                                                <x-clinico.semaforo :nivel="$medicamento['nivel']" tamano="md" title="{{ $descripcion }}" />
                                                <span class="sr-only">{{ $descripcion }}</span>
                                            </li>
                                        @endforeach
                                    </ul>
                                </td>
                                <td class="px-6 py-6">
                                    @if ($fila['fase'] === 'pendiente')
                                        <span class="text-base text-[#64748B]" aria-label="{{ __('Sin datos') }}">—</span>
                                    @else
                                    <span class="flex items-center gap-1.5 text-base font-semibold {{ $tendencia['clase'] }}">
                                        <x-dynamic-component :component="'lucide-'.$tendencia['icono']" class="size-4" aria-hidden="true" />{{ $tendencia['texto'] }}
                                    </span>
                                    @endif
                                </td>
                                <td class="px-6 py-6 text-center text-[22px] font-bold text-[#0B1220] tnum">{{ $fila['barreras'] }}</td>
                                <td class="px-6 py-6">
                                    @if ($fila['fase'] === 'pendiente')
                                        <span class="inline-flex rounded-full bg-[#F0F4F9] px-3.5 py-1 text-sm font-semibold whitespace-nowrap text-[#475569]" title="{{ __('Aún no ha introducido el código en la app') }}">{{ __('Pendiente de registro') }}</span>
                                        <a href="{{ route('clinico.pacientes.tratamiento.edit', $paciente) }}" @click.stop class="mt-1.5 flex items-center gap-1 text-sm font-semibold whitespace-nowrap text-navy hover:underline">
                                            <x-lucide-pencil class="size-3.5" aria-hidden="true" />{{ $fila['medicamentos']->isEmpty() ? __('Indicar tratamiento') : __('Editar tratamiento indicado') }}
                                        </a>
                                    @elseif ($fila['fase'] === 'implantacion')
                                        <span class="inline-flex rounded-full border-2 border-[#163A63] px-3.5 py-1 text-base font-semibold whitespace-nowrap text-[#163A63] italic">{{ __('Implantación') }}</span>
                                    @else
                                        <span class="text-base font-semibold text-[#163A63] italic">{{ __('Cumplimiento') }}</span>
                                    @endif
                                </td>
                                <td class="px-6 py-6 text-center">
                                    {{-- Solo informativa: mostrará lo que responda el paciente sobre cómo se encuentra (aún no se le pregunta) --}}
                                    <span class="text-base text-[#64748B]" title="{{ __('Sin respuesta del paciente') }}"><span aria-hidden="true">—</span><span class="sr-only">{{ __('Sin respuesta del paciente') }}</span></span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                @if ($filas->isEmpty())
                    <p class="px-6 py-10 text-center text-muted">{{ __('No tienes pacientes activos.') }}</p>
                @else
                    <p x-show="!hayResultados" x-cloak class="px-6 py-10 text-center text-muted">{{ __('No hay pacientes que coincidan con la búsqueda o los filtros.') }}</p>
                @endif
            </div>
        </div>

    </div>
</x-layouts.clinico>

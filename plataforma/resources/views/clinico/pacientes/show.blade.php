<x-layouts.clinico :titulo="$paciente->codigo" activa="pacientes">
    @php
        $colorBarra = fn ($nivel) => match ($nivel) {
            \App\Enums\NivelAdherencia::Buena => '#8BC34A',
            \App\Enums\NivelAdherencia::Mejorable => '#FF8A00',
            \App\Enums\NivelAdherencia::Critica => '#FF3341',
            default => '#C3CEDD',
        };
        $evolucionVista = collect($evolucion)->map(fn ($meses) => collect($meses)->map(fn ($m) => [
            'etiqueta' => $m['etiqueta'], 'porcentaje' => $m['porcentaje'], 'actual' => $m['actual'], 'color' => $m['actual'] ? $colorBarra($m['nivel']) : '#C3CEDD',
        ]));
        $nombresMedicamentos = $medicamentos->mapWithKeys(fn ($m) => [$m['tratamiento']->id => trim($m['tratamiento']->farmaco->nombre_comercial.' '.$m['tratamiento']->farmaco->concentracion)]);
        $primero = $medicamentos->sortBy(fn ($m) => $m['porcentaje'] ?? 101)->first();
    @endphp

    <div class="overflow-hidden rounded-[1.75rem] bg-white shadow-card">
        {{-- Cabecera --}}
        <div class="flex items-center justify-between border-b border-[#E3E9F1] px-9 py-6">
            <a href="{{ route('clinico.pacientes.index') }}" class="flex items-center gap-3 text-lg font-semibold text-navy hover:underline">
                <x-lucide-arrow-left class="size-5" aria-hidden="true" />{{ __('Volver al listado') }}
            </a>
            <div class="flex items-center gap-3" x-data="nombreLocal(@js($paciente->codigo))">
                <div class="text-right">
                    <h1 class="font-mono text-xl font-bold text-[#0B1220]">{{ $paciente->codigo }}</h1>
                    <p class="text-sm text-muted">
                        {{ $paciente->enfermedades->map->nombre->join(', ') }}
                        <span x-show="visible && nombre && !editando" x-cloak x-text="'· ' + nombre"></span>
                    </p>
                    <form x-show="visible && editando" x-cloak class="mt-1 flex justify-end gap-1" @submit.prevent="guardar()">
                        <label for="nombre-local" class="sr-only">{{ __('Nombre (solo en este navegador)') }}</label>
                        <input id="nombre-local" x-model="nombre" class="campo min-h-8 w-48 px-2 text-sm" placeholder="{{ __('Solo en este navegador') }}">
                        <button type="submit" class="rounded-lg border border-borde px-2 text-sm font-semibold text-navy">{{ __('OK') }}</button>
                    </form>
                </div>
                <button type="button" class="flex size-10 items-center justify-center rounded-full text-muted hover:bg-fondo hover:text-navy" @click="alternar()" :aria-pressed="visible" aria-label="{{ __('Mostrar u ocultar el nombre') }}">
                    <x-lucide-eye class="size-5" x-show="!visible" aria-hidden="true" />
                    <x-lucide-eye-off class="size-5" x-show="visible" x-cloak aria-hidden="true" />
                </button>
            </div>
        </div>

        <div class="space-y-12 px-9 py-9">
            @if ($paciente->estado === \App\Enums\EstadoPaciente::Pendiente)
                <div class="flex flex-wrap items-center justify-between gap-4 rounded-xl bg-[#F0F4F9] px-6 py-5">
                    <p>
                        <span class="block font-bold text-[#0B1220]">{{ __('Pendiente de registro') }}</span>
                        <span class="block text-[#475569]">{{ __('Aún no ha introducido el código en la app') }}</span>
                    </p>
                    <a href="{{ route('clinico.pacientes.tratamiento.edit', $paciente) }}" class="btn-secundario">
                        <x-lucide-pencil class="size-4" aria-hidden="true" />{{ $medicamentos->isEmpty() ? __('Indicar tratamiento') : __('Editar tratamiento indicado') }}
                    </a>
                </div>
            @endif

            @if ($cambiosRegistro)
                <section class="rounded-xl border border-[#F5C77E] bg-[#FFF8EB] px-6 py-5" aria-labelledby="t-cambios">
                    <div class="flex flex-wrap items-start justify-between gap-4">
                        <div>
                            <h2 id="t-cambios" class="flex items-center gap-2 font-bold text-[#0B1220]">
                                <x-lucide-file-pen-line class="size-5 text-[#B45309]" aria-hidden="true" />{{ __('Al registrarse cambió el tratamiento que le indicaste:') }}
                            </h2>
                            <x-clinico.cambios-tratamiento :cambios="$cambiosRegistro->detalle['cambios'] ?? []" class="mt-2 space-y-1" />
                        </div>
                        <form method="POST" action="{{ route('clinico.alertas.revisar', $cambiosRegistro) }}">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="btn-secundario min-h-11 text-sm"><x-lucide-check class="size-4" aria-hidden="true" />{{ __('Marcar revisada') }}</button>
                        </form>
                    </div>
                </section>
            @endif

            {{-- Resumen + evolución --}}
            <section class="grid grid-cols-1 gap-10 xl:grid-cols-[22rem_minmax(0,1fr)]"
                     x-data="{ seleccionado: @js($primero['tratamiento']->id ?? null), evolucion: @js($evolucionVista), nombres: @js($nombresMedicamentos) }">
                <div>
                    <p class="flex items-center gap-3 font-display text-5xl font-bold text-[#0B1220] tnum">
                        {{ $medicamentos->count() }}<x-lucide-pill class="size-10 text-[#64748B]" aria-hidden="true" />
                    </p>
                    <span class="sr-only">{{ trans_choice(':count medicamento|:count medicamentos', $medicamentos->count()) }}</span>
                    <div class="mt-6 flex flex-wrap gap-4" role="group" aria-label="{{ __('Adherencia por medicamento') }}">
                        @foreach ($medicamentos as $m)
                            @php $descripcion = $nombresMedicamentos[$m['tratamiento']->id].': '.($m['porcentaje'] === null ? __('sin datos') : $m['porcentaje'].' %').' ('.$m['nivel']->etiqueta().')'; @endphp
                            <button type="button" class="rounded-md ring-offset-2 transition" :class="seleccionado === {{ $m['tratamiento']->id }} ? 'ring-2 ring-navy' : 'hover:ring-2 hover:ring-borde'"
                                    @click="seleccionado = {{ $m['tratamiento']->id }}" :aria-pressed="seleccionado === {{ $m['tratamiento']->id }}" aria-label="{{ $descripcion }}">
                                <x-clinico.semaforo :nivel="$m['nivel']" tamano="xl" title="{{ $descripcion }}" />
                            </button>
                        @endforeach
                    </div>

                    <h2 class="mt-10 font-sans text-xl font-bold text-texto">{{ __('Leyenda') }}</h2>
                    <ul class="mt-4 space-y-3 text-[17px]">
                        <li class="flex items-start gap-3"><span class="mt-1 size-5 shrink-0 bg-[#8BC34A]" aria-hidden="true"></span>{{ __(':min% - 100%: Adherencia óptima', ['min' => $umbralBuena]) }}</li>
                        <li class="flex items-start gap-3"><span class="mt-1 size-5 shrink-0 bg-[#FF8A00]" aria-hidden="true"></span>{{ __(':min% - :max%: Adherencia moderada', ['min' => $umbralMejorable, 'max' => $umbralBuena - 1]) }}</li>
                        <li class="flex items-start gap-3"><span class="mt-1 size-5 shrink-0 bg-[#FF3341]" aria-hidden="true"></span>{{ __('< :max%: Baja adherencia', ['max' => $umbralMejorable]) }}</li>
                    </ul>
                    <p class="mt-4 text-sm text-muted">{{ __('Adherencia de los últimos 30 días. Pulsa un cuadrado para ver su evolución.') }}</p>
                </div>

                <div>
                    <div class="flex items-baseline justify-between gap-4">
                        <h2 class="font-sans text-2xl font-bold text-texto">{{ __('Evolución de adherencia') }} <span x-show="seleccionado" x-text="'· ' + (nombres[seleccionado] ?? '')"></span></h2>
                        <span class="text-sm font-semibold tracking-wide whitespace-nowrap text-[#64748B] uppercase">{{ __('Últimos 6 meses') }}</span>
                    </div>
                    <template x-if="seleccionado">
                        <div class="mt-6 grid grid-cols-[3rem_1fr] gap-3">
                            <div class="flex h-80 flex-col justify-between pt-10 pb-8 text-right text-sm text-muted tnum" aria-hidden="true">
                                <span>100%</span><span>75%</span><span>50%</span><span>25%</span><span>0%</span>
                            </div>
                            <div class="grid h-80 grid-cols-6 gap-4" aria-hidden="true">
                                <template x-for="dato in evolucion[seleccionado]" :key="dato.etiqueta">
                                    <div class="flex h-full flex-col items-center">
                                        <span class="h-10 border-b border-borde text-lg font-bold text-texto tnum" x-text="dato.porcentaje === null ? '—' : dato.porcentaje + '%'"></span>
                                        <div class="relative flex w-full flex-1 items-end">
                                            <div class="w-full rounded-t-md" :style="`height: ${dato.porcentaje ?? 0}%; background: ${dato.color}`"></div>
                                        </div>
                                        <span class="mt-3 h-5 font-semibold text-[#64748B] uppercase" x-text="dato.etiqueta"></span>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </template>
                    <table class="sr-only">
                        <caption>{{ __('Adherencia mensual por medicamento') }}</caption>
                        @foreach ($evolucion as $id => $meses)
                            <tr><th scope="row">{{ $nombresMedicamentos[$id] }}</th>
                                @foreach ($meses as $datoMes)<td>{{ $datoMes['etiqueta'] }}: {{ $datoMes['porcentaje'] === null ? __('sin datos') : $datoMes['porcentaje'].'%' }}</td>@endforeach
                            </tr>
                        @endforeach
                    </table>
                </div>
            </section>

            {{-- Detalle de medicación --}}
            <section aria-labelledby="t-detalle">
                <h2 id="t-detalle" class="font-sans text-2xl font-bold tracking-tight text-texto uppercase">{{ __('Detalle de medicación') }}</h2>
                <div class="mt-6 overflow-x-auto rounded-2xl border border-borde">
                    <table class="w-full text-[17px]">
                        <thead class="bg-[#163A63] text-left text-white">
                            <tr>
                                <th scope="col" class="px-7 py-6 font-bold">{{ __('Medicamento') }}</th>
                                <th scope="col" class="px-7 py-6 font-bold">{{ __('Pauta') }}</th>
                                <th scope="col" class="px-7 py-6 font-bold">{{ __('Fecha de inicio') }}</th>
                                <th scope="col" class="px-7 py-6 font-bold">{{ __('Fase del tratamiento') }}</th>
                                <th scope="col" class="px-7 py-6 font-bold capitalize">{{ $mes }}</th>
                                <th scope="col" class="px-7 py-6 font-bold">{{ __('Barrera detectada') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($medicamentos as $m)
                                <tr class="border-t border-[#EDF2F7]">
                                    <th scope="row" class="px-7 py-6 text-left font-bold text-texto">{{ $nombresMedicamentos[$m['tratamiento']->id] }}</th>
                                    <td class="px-7 py-6 font-mono tnum" title="{{ __('Mañana - mediodía - noche') }}">{{ $m['pauta'] }}</td>
                                    <td class="px-7 py-6 tnum {{ $m['iniciacion'] ? 'bg-[#DCF2C4]' : '' }}">{{ $m['inicio']->format('j/n/Y') }}</td>
                                    <td class="px-7 py-6 font-bold">{{ $m['iniciacion'] ? __('Iniciación') : __('Implementación') }}</td>
                                    <td class="bg-[#DCF2C4] px-7 py-6">
                                        <span class="inline-flex items-center gap-2 rounded-xl px-3 py-2 font-bold tnum {{ $m['mes_nivel'] === \App\Enums\NivelAdherencia::Critica ? 'border-2 border-navy' : '' }}">
                                            <span class="size-4" style="background: {{ $colorBarra($m['mes_nivel']) }}" aria-hidden="true"></span>
                                            {{ $m['mes_porcentaje'] === null ? '—' : $m['mes_porcentaje'].'%' }}
                                            <span class="sr-only">({{ $m['mes_nivel']->etiqueta() }})</span>
                                        </span>
                                    </td>
                                    <td class="px-7 py-6">{{ $m['barrera']?->texto ?? '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <p class="mt-3 text-sm text-muted">{{ __('Pauta: tomas de mañana - mediodía - noche. Barrera detectada: la más frecuente en los últimos 90 días.') }}</p>
            </section>

            {{-- Sugerencias + intervenciones --}}
            <section class="grid grid-cols-1 gap-8 xl:grid-cols-2">
                <div>
                    <h2 class="font-sans text-2xl font-bold tracking-tight text-texto uppercase">{{ __('Sugerencias para el facultativo') }}</h2>
                    <div class="mt-6 rounded-2xl bg-[#F0F4F9] px-8 py-6">
                        @if ($sugerencias->isEmpty())
                            <p class="text-muted">{{ __('Sin sugerencias: el paciente no ha reportado barreras en los últimos 90 días.') }}</p>
                        @else
                            <ul class="list-disc space-y-4 pl-5 text-[17px]">
                                @foreach ($sugerencias as $sugerencia)
                                    <li><strong>{{ $sugerencia['medicamento'] }}:</strong> {{ $sugerencia['texto'] }}</li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                </div>

                <div>
                    <h2 class="font-sans text-2xl font-bold tracking-tight text-texto uppercase">{{ __('Intervenciones realizadas') }}</h2>
                    <div class="mt-6 rounded-2xl bg-[#F0F4F9] px-8 py-6">
                        @if ($intervenciones->isNotEmpty())
                            <ul class="list-disc space-y-3 pl-5 text-[17px]">
                                @foreach ($intervenciones as $intervencion)
                                    <li>{{ $intervencion->texto }} <span class="text-sm text-muted">· {{ $intervencion->fecha->format('j/n/Y') }} · {{ $intervencion->autor->name }}</span></li>
                                @endforeach
                            </ul>
                        @else
                            <p class="text-muted">{{ __('Todavía no hay intervenciones registradas.') }}</p>
                        @endif
                        <form method="POST" action="{{ route('clinico.pacientes.intervenciones.store', $paciente) }}" class="mt-5 flex flex-wrap gap-2 border-t border-borde pt-5">
                            @csrf
                            <label for="int-fecha" class="sr-only">{{ __('Fecha') }}</label>
                            <input id="int-fecha" name="fecha" type="date" class="campo min-h-10 w-40 text-sm" value="{{ old('fecha', now()->toDateString()) }}" max="{{ now()->toDateString() }}" required>
                            <label for="int-texto" class="sr-only">{{ __('Intervención') }}</label>
                            <input id="int-texto" name="texto" class="campo min-h-10 min-w-56 flex-1 text-sm" value="{{ old('texto') }}" placeholder="{{ __('Ej.: llamada para revisar horarios') }}" maxlength="1000" required>
                            <button type="submit" class="btn-primario min-h-10 px-5 text-sm">{{ __('Añadir') }}</button>
                            @error('texto') <p class="campo-error w-full" role="alert">{{ $message }}</p> @enderror
                            @error('fecha') <p class="campo-error w-full" role="alert">{{ $message }}</p> @enderror
                        </form>
                    </div>
                </div>
            </section>

            {{-- Barreras por dimensión OMS + notas clínicas (PRD §5.9) --}}
            <section class="grid grid-cols-1 gap-8 xl:grid-cols-2">
                <div>
                    <h2 class="font-sans text-2xl font-bold tracking-tight text-texto uppercase">{{ __('Barreras por dimensión OMS') }}</h2>
                    @php $maximo = max(1, $dimensiones->max('total')); @endphp
                    <ul class="mt-6 space-y-4 rounded-2xl border border-borde px-8 py-6">
                        @foreach ($dimensiones as $fila)
                            <li>
                                <div class="flex justify-between"><span class="{{ $fila['total'] ? 'font-medium' : 'text-muted' }}">{{ $fila['dimension']->etiqueta() }}</span><span class="font-bold tnum">{{ $fila['total'] }}</span></div>
                                <div class="mt-1.5 h-2 rounded-full bg-[#EDF2F7]"><div class="h-2 rounded-full bg-navy" style="width: {{ $fila['total'] / $maximo * 100 }}%"></div></div>
                            </li>
                        @endforeach
                        <li class="text-sm text-muted">{{ __('Reportes de los últimos 90 días.') }}</li>
                    </ul>
                </div>

                <div>
                    <h2 class="font-sans text-2xl font-bold tracking-tight text-texto uppercase">{{ __('Notas clínicas') }}</h2>
                    <div class="mt-6 rounded-2xl border border-borde px-8 py-6">
                        <form method="POST" action="{{ route('clinico.pacientes.notas.store', $paciente) }}">
                            @csrf
                            <label for="nota" class="sr-only">{{ __('Nueva nota') }}</label>
                            <textarea id="nota" name="texto" class="campo min-h-24 py-3 text-sm" maxlength="2000" placeholder="{{ __('Escribe una nota') }}" required>{{ old('texto') }}</textarea>
                            <div class="mt-2 flex items-center justify-between">
                                <p class="text-xs text-muted">{{ __('Se guardan cifradas y solo las ve el equipo sanitario.') }}</p>
                                <button type="submit" class="btn-primario min-h-10 px-5 text-sm">{{ __('Guardar nota') }}</button>
                            </div>
                        </form>
                        <ul class="mt-4 space-y-3">
                            @foreach ($notas as $nota)
                                <li class="rounded-lg bg-fondo p-3">
                                    <p class="text-xs font-semibold text-muted">{{ $nota->created_at->format('j/n/Y H:i') }} · {{ $nota->autor->name }}</p>
                                    <p class="mt-1 text-sm whitespace-pre-line">{{ $nota->texto }}</p>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </section>
        </div>
    </div>
</x-layouts.clinico>

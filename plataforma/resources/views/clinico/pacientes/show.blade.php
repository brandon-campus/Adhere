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
        // Solo su profesional, y con el paciente ya registrado.
        $editable = $paciente->estado === \App\Enums\EstadoPaciente::Activo && auth()->user()->can('update', $paciente);
        $nombresMedicamentos = $medicamentos->mapWithKeys(fn ($m) => [$m['tratamiento']->id => $m['tratamiento']->nombreConDosis()]);
    @endphp

    <div class="flex items-start gap-4">
    {{-- Fijo a la izquierda del informe al desplazarse --}}
    <a href="{{ route('clinico.pacientes.index') }}" class="sticky top-8 flex w-16 shrink-0 flex-col items-center gap-1.5 text-center text-sm leading-tight font-semibold text-navy hover:underline">
        <span class="flex size-12 items-center justify-center rounded-full bg-white shadow-card"><x-lucide-arrow-left class="size-5" aria-hidden="true" /></span>
        {{ __('Volver al listado') }}
    </a>

    <div class="min-w-0 flex-1 overflow-hidden rounded-[1.75rem] bg-white shadow-card">
        {{-- Cabecera --}}
        <div class="border-b border-[#E3E9F1] px-9 py-6">
            <div class="flex flex-row-reverse items-center justify-between gap-4">
                @if ($paciente->estado === \App\Enums\EstadoPaciente::Activo)
                    @can('update', $paciente)
                        <form method="POST" action="{{ route('clinico.pacientes.pin.restablecer', $paciente) }}" x-data @submit.prevent="$dispatch('confirmar', { form: $el, titulo: @js(__('¿Restablecer el PIN?')), texto: @js(__('¿Restablecer el PIN de :codigo? Se generará un PIN temporal y el móvil vinculado dejará de tener acceso hasta que el paciente vuelva a entrar.', ['codigo' => $paciente->codigo])), boton: @js(__('Sí, restablecer')) })">
                            @csrf
                            <button type="submit" class="btn-secundario min-h-10 text-sm">
                                <x-lucide-key-round class="size-4" aria-hidden="true" />{{ __('Restablecer PIN') }}
                            </button>
                        </form>
                    @endcan
                @endif
                <div class="flex items-center gap-3" x-data="nombreLocal(@js($paciente->codigo))">
                    <div>
                        <h1 class="font-mono text-xl font-bold text-[#0B1220]">{{ $paciente->codigo }}</h1>
                        <p class="text-sm text-muted">
                            {{ $paciente->enfermedades->map->nombre->join(', ') }}
                            <span x-show="visible && nombre && !editando" x-cloak x-text="'· ' + nombre"></span>
                        </p>
                        <form x-show="visible && editando" x-cloak class="mt-1 flex gap-1" @submit.prevent="guardar()">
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
        </div>

        <div class="space-y-12 px-9 py-9">
            @if (session('pinTemporal'))
                <div class="rounded-xl border border-[#8BC34A] bg-[#F3F9EC] px-6 py-5" role="status">
                    <p class="font-bold text-[#0B1220]">{{ __('PIN temporal: :pin', ['pin' => session('pinTemporal')]) }}</p>
                    <p class="mt-1 text-[#475569]">{{ __('Dáselo al paciente: en la app, debe pulsar «Iniciar sesión» y entrar con su código y este PIN. Después elegirá uno nuevo. Este PIN no se volverá a mostrar.') }}</p>
                </div>
            @endif
            @if ($paciente->estado === \App\Enums\EstadoPaciente::Pendiente)
                <div class="flex flex-wrap items-center justify-between gap-4 rounded-xl bg-[#F0F4F9] px-6 py-5">
                    <p>
                        <span class="block font-bold text-[#0B1220]">{{ __('Pendiente de registro') }}</span>
                        <span class="block text-[#475569]">{{ __('Aún no ha introducido el código en la app') }}</span>
                    </p>
                    <div class="flex flex-wrap items-center gap-2">
                        <x-clinico.entrega-codigo :paciente="$paciente" />
                        <a href="{{ route('clinico.pacientes.tratamiento.edit', $paciente) }}" class="btn-secundario min-h-11 text-sm">
                            <x-lucide-pencil class="size-4" aria-hidden="true" />{{ $medicamentos->isEmpty() ? __('Indicar tratamiento') : __('Editar tratamiento indicado') }}
                        </a>
                    </div>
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

            {{-- Adherencia global + detalle de medicación: el gráfico de evolución se abre desde el porcentaje del mes --}}
            <div class="space-y-12" x-data="{
                    seleccionado: null,
                    meses: 3,
                    evolucion: @js($evolucionVista),
                    nombres: @js($nombresMedicamentos),
                    get datos() { return (this.evolucion[this.seleccionado] ?? []).slice(-this.meses) },
                    abrir(id) {
                        this.seleccionado = this.seleccionado === id ? null : id;
                        if (this.seleccionado) this.$nextTick(() => this.$refs.grafico.scrollIntoView({ behavior: 'smooth', block: 'nearest' }));
                    },
                 }">
                <section class="grid grid-cols-1 gap-10 xl:grid-cols-[22rem_minmax(0,1fr)]" aria-labelledby="t-global">
                    <div>
                        <h2 id="t-global" class="font-sans text-2xl font-bold tracking-tight text-texto uppercase">{{ __('Adherencia global') }}</h2>
                        <p class="mt-6 flex items-center gap-3 font-display text-5xl font-bold text-[#0B1220] tnum">
                            {{ $medicamentos->count() }}<x-lucide-pill class="size-10 text-[#64748B]" aria-hidden="true" />
                        </p>
                        <span class="sr-only">{{ trans_choice(':count medicamento|:count medicamentos', $medicamentos->count()) }}</span>
                        <ul class="mt-6 flex flex-wrap gap-4" aria-label="{{ __('Adherencia por medicamento') }}">
                            @foreach ($medicamentos as $m)
                                @php $descripcion = $nombresMedicamentos[$m['tratamiento']->id].': '.($m['porcentaje'] === null ? __('sin datos') : $m['porcentaje'].' %').' ('.$m['nivel']->etiqueta().')'; @endphp
                                <li><x-clinico.semaforo :nivel="$m['nivel']" tamano="xl" title="{{ $descripcion }}" /><span class="sr-only">{{ $descripcion }}</span></li>
                            @endforeach
                        </ul>

                        <h3 class="mt-10 font-sans text-xl font-bold text-texto">{{ __('Leyenda') }}</h3>
                        <ul class="mt-4 space-y-3 text-[17px]">
                            <li class="flex items-start gap-3"><span class="mt-1 size-5 shrink-0 bg-[#8BC34A]" aria-hidden="true"></span>{{ __(':min% - 100%: Adherencia óptima', ['min' => $umbralBuena]) }}</li>
                            <li class="flex items-start gap-3"><span class="mt-1 size-5 shrink-0 bg-[#FF8A00]" aria-hidden="true"></span>{{ __(':min% - :max%: Adherencia moderada', ['min' => $umbralMejorable, 'max' => $umbralBuena - 1]) }}</li>
                            <li class="flex items-start gap-3"><span class="mt-1 size-5 shrink-0 bg-[#FF3341]" aria-hidden="true"></span>{{ __('< :max%: Baja adherencia', ['max' => $umbralMejorable]) }}</li>
                        </ul>
                        <p class="mt-4 text-sm text-muted">{{ __('Adherencia de los últimos :dias días. Pulsa el porcentaje de un mes en la tabla para ver su evolución.', ['dias' => $periodoAdherencia]) }}</p>
                    </div>

                    {{-- Evolución: oculta hasta pulsar un porcentaje de la tabla --}}
                    <div id="grafico-evolucion" x-ref="grafico" class="scroll-mt-8">
                        <template x-if="seleccionado">
                            <div class="rounded-2xl border border-borde p-6 shadow-card" role="region" :aria-label="@js(__('Evolución de :medicamento')).replace(':medicamento', nombres[seleccionado] ?? '')">
                                <div class="flex flex-wrap items-center justify-between gap-3">
                                    <h3 class="font-sans text-xl font-bold text-texto" x-text="@js(__('Evolución de :medicamento')).replace(':medicamento', nombres[seleccionado] ?? '')"></h3>
                                    <div class="flex items-center gap-2">
                                        <label for="meses-evolucion" class="sr-only">{{ __('Periodo') }}</label>
                                        <select id="meses-evolucion" x-model.number="meses" class="campo min-h-10 w-auto py-1 pr-8 text-sm font-semibold">
                                            @foreach ([3, 6, 12] as $n)
                                                <option value="{{ $n }}">{{ __(':count meses', ['count' => $n]) }}</option>
                                            @endforeach
                                        </select>
                                        <button type="button" class="flex size-10 items-center justify-center rounded-full text-muted hover:bg-fondo hover:text-navy" @click="seleccionado = null" aria-label="{{ __('Cerrar') }}">
                                            <x-lucide-x class="size-5" aria-hidden="true" />
                                        </button>
                                    </div>
                                </div>
                                <div class="mt-6 grid grid-cols-[3rem_1fr] gap-3" aria-hidden="true">
                                    <div class="flex h-72 flex-col justify-between pt-10 pb-8 text-right text-sm text-muted tnum">
                                        <span>100%</span><span>75%</span><span>50%</span><span>25%</span><span>0%</span>
                                    </div>
                                    <div class="grid h-72 gap-3" :style="`grid-template-columns: repeat(${datos.length}, minmax(0, 1fr))`">
                                        <template x-for="dato in datos" :key="dato.etiqueta">
                                            <div class="flex h-full flex-col items-center">
                                                <span class="h-10 border-b border-borde text-base font-bold text-texto tnum" x-text="dato.porcentaje === null ? '—' : dato.porcentaje + '%'"></span>
                                                <div class="relative flex w-full flex-1 items-end">
                                                    <div class="w-full rounded-t-md" :style="`height: ${dato.porcentaje ?? 0}%; background: ${dato.color}`"></div>
                                                </div>
                                                <span class="mt-3 h-5 text-sm font-semibold text-[#64748B] uppercase" x-text="dato.etiqueta"></span>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            </div>
                        </template>
                        <table class="sr-only">
                            <caption>{{ __('Adherencia mensual por medicamento') }}</caption>
                            @foreach ($evolucion as $id => $mesesEvolucion)
                                <tr><th scope="row">{{ $nombresMedicamentos[$id] }}</th>
                                    @foreach ($mesesEvolucion as $datoMes)<td>{{ $datoMes['etiqueta'] }}: {{ $datoMes['porcentaje'] === null ? __('sin datos') : $datoMes['porcentaje'].'%' }}</td>@endforeach
                                </tr>
                            @endforeach
                        </table>
                    </div>
                </section>

                {{-- Detalle de medicación: una sola tabla con la pauta, las barreras que marca el paciente y las que detecta el asistente
                     (solo la clasificación). Su profesional edita o elimina cada medicamento desde la fila. --}}
                <section id="informe-asistente" aria-labelledby="t-detalle" class="scroll-mt-8">
                    <div class="flex flex-wrap items-end justify-between gap-4">
                        <div>
                            <h2 id="t-detalle" class="font-sans text-2xl font-bold tracking-tight text-texto uppercase">{{ __('Detalle de medicación') }}</h2>
                            @if ($ultimoCambioTratamiento)
                                <p class="text-[#475569]">{{ __('Última modificación: :fecha por :nombre', ['fecha' => $ultimoCambioTratamiento->created_at->format('j/n/Y H:i'), 'nombre' => $ultimoCambioTratamiento->usuario?->name ?? '—']) }}</p>
                            @endif
                        </div>
                        @if ($editable)
                            <a href="{{ route('clinico.pacientes.medicamentos.create', $paciente) }}" class="btn-primario">
                                <x-lucide-plus class="size-5" aria-hidden="true" />{{ __('Añadir medicamento') }}
                            </a>
                        @endif
                    </div>
                    <div class="mt-6 overflow-x-auto rounded-2xl border border-borde">
                        <table class="w-full text-[17px]">
                            <thead class="bg-[#163A63] text-left text-white">
                                <tr>
                                    <th scope="col" class="px-6 py-5 font-bold">{{ __('Medicamento') }}</th>
                                    <th scope="col" class="px-6 py-5 font-bold">{{ __('Pauta') }}</th>
                                    <th scope="col" class="px-6 py-5 font-bold">{{ __('Fecha de inicio') }}</th>
                                    <th scope="col" class="px-6 py-5 font-bold">{{ __('Fase') }}</th>
                                    <th scope="col" class="px-6 py-5 font-bold">{{ __('Adherencia') }} <span class="block text-sm font-semibold capitalize opacity-80">{{ $mes }}</span></th>
                                    <th scope="col" class="px-6 py-5 font-bold">{{ __('Barrera detectada') }}</th>
                                    @if ($editable)
                                        <th scope="col" class="px-6 py-5 font-bold"><span class="sr-only">{{ __('Acciones') }}</span></th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($informe['filas'] as $fila)
                                    @php $m = $fila['medicamento']; @endphp
                                    <tr class="border-t border-[#EDF2F7] align-top">
                                        @if ($m)
                                            @php $t = $m['tratamiento']; @endphp
                                            <th scope="row" class="px-6 py-5 text-left font-bold text-texto">
                                                {{ $nombresMedicamentos[$t->id] }}
                                                @if ($t->formaYMarca() !== '')
                                                    <span class="block text-sm font-normal text-muted">{{ $t->formaYMarca() }}</span>
                                                @endif
                                                @unless ($t->seguimiento_app)
                                                    <span class="mt-1 inline-block rounded-full bg-[#EDF2F7] px-2.5 py-0.5 text-sm font-semibold text-[#475569]">{{ __('Desactivado en la app') }}</span>
                                                @endunless
                                            </th>
                                            <td class="px-6 py-5">
                                                @if ($m['a_demanda'])
                                                    <span class="font-semibold">{{ __('A demanda') }}</span>
                                                    <span class="mt-1 block text-sm text-muted tnum">{{ trans_choice('Usado :count vez|Usado :count veces', $m['usos']) }}</span>
                                                @else
                                                    <span class="font-mono tnum" title="{{ __('Mañana - tarde - noche') }}">{{ $m['pauta'] }}</span>
                                                    @if ($t->pautaVigente)
                                                        <span class="mt-1 block text-sm text-muted tnum">{{ __(':dosis al día', ['dosis' => $t->dosis($t->pautaVigente->unidadesPorDia())]) }}</span>
                                                    @endif
                                                @endif
                                            </td>
                                            <td class="px-6 py-5 tnum {{ $m['iniciacion'] ? 'bg-[#DCF2C4]' : '' }}">{{ $m['inicio']->format('j/n/Y') }}</td>
                                            <td class="px-6 py-5 font-bold">{{ $m['iniciacion'] ? __('Iniciación') : __('Implementación') }}</td>
                                            <td class="px-6 py-5">
                                                @php $textoMes = $m['mes_porcentaje'] === null ? '—' : $m['mes_porcentaje'].'%'; @endphp
                                                @if ($m['a_demanda'])
                                                    <span class="text-muted" title="{{ __('Los medicamentos a demanda no cuentan para la adherencia.') }}">—</span>
                                                @else
                                                    <button type="button" @click="abrir({{ $t->id }})" aria-controls="grafico-evolucion" :aria-expanded="seleccionado === {{ $t->id }}"
                                                            aria-label="{{ __('Ver evolución de :medicamento (:porcentaje, :nivel)', ['medicamento' => $nombresMedicamentos[$t->id], 'porcentaje' => $textoMes, 'nivel' => $m['mes_nivel']->etiqueta()]) }}"
                                                            class="inline-flex cursor-pointer items-center gap-2 rounded-xl px-3 py-2 font-bold tnum hover:bg-[#F0F4F9] {{ $m['mes_nivel'] === \App\Enums\NivelAdherencia::Critica ? 'border-2 border-navy' : '' }}"
                                                            :class="seleccionado === {{ $t->id }} && 'bg-[#F0F4F9] ring-2 ring-navy'">
                                                        <span class="size-4" style="background: {{ $colorBarra($m['mes_nivel']) }}" aria-hidden="true"></span>
                                                        <span>{{ $textoMes }}</span>
                                                        <x-lucide-eye class="size-4 text-muted" aria-hidden="true" />
                                                    </button>
                                                @endif
                                            </td>
                                        @else
                                            <th scope="row" class="px-6 py-5 text-left font-semibold text-muted italic">{{ __('Sin medicamento identificado') }}</th>
                                            <td class="px-6 py-5 text-muted">—</td>
                                            <td class="px-6 py-5 text-muted">—</td>
                                            <td class="px-6 py-5 text-muted">—</td>
                                            <td class="px-6 py-5 text-muted">—</td>
                                        @endif
                                        <td class="px-6 py-5">
                                            @if ($fila['barreras']->isEmpty())
                                                <span class="text-muted">{{ __('Ninguna') }}</span>
                                            @else
                                                <ul class="space-y-1">
                                                    @foreach ($fila['barreras'] as $b)
                                                        <li title="{{ $b['dimension']?->etiqueta() ?? __('Sin clasificar') }}">{{ $b['nombre'] }} <span class="tnum text-muted">(x{{ $b['veces'] }})</span></li>
                                                    @endforeach
                                                </ul>
                                            @endif
                                        </td>
                                        @if ($editable)
                                            <td class="px-6 py-5">
                                                @if ($m)
                                                    <div class="flex justify-end gap-2">
                                                        <a href="{{ route('clinico.pacientes.medicamentos.edit', [$paciente, $t]) }}" class="btn-secundario min-h-10 text-sm" aria-label="{{ __('Editar :medicamento', ['medicamento' => $nombresMedicamentos[$t->id]]) }}">
                                                            <x-lucide-pencil class="size-4" aria-hidden="true" />{{ __('Editar') }}
                                                        </a>
                                                        <form method="POST" action="{{ route('clinico.pacientes.medicamentos.destroy', [$paciente, $t]) }}" x-data @submit.prevent="$dispatch('confirmar', { form: $el, titulo: @js(__('¿Eliminar medicamento?')), texto: @js(__('¿Eliminar :medicamento del tratamiento? Se conserva su historial y dejan de generarse sus tomas.', ['medicamento' => $nombresMedicamentos[$t->id]])), boton: @js(__('Sí, eliminar')) })">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button type="submit" class="btn-secundario min-h-10 px-3 text-critico" aria-label="{{ __('Eliminar :medicamento', ['medicamento' => $nombresMedicamentos[$t->id]]) }}" title="{{ __('Eliminar') }}">
                                                                <x-lucide-trash-2 class="size-4" aria-hidden="true" />
                                                            </button>
                                                        </form>
                                                    </div>
                                                @endif
                                            </td>
                                        @endif
                                    </tr>
                                @empty
                                    <tr><td colspan="{{ $editable ? 7 : 6 }}" class="px-6 py-5 text-muted">{{ __('El paciente no tiene medicamentos activos.') }}</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if ($paciente->suplementos->isNotEmpty())
                        <p class="mt-4 px-1 text-[17px] text-[#334155]"><strong>{{ __('Suplementos que toma:') }}</strong> {{ $paciente->suplementos->pluck('nombre')->join(', ') }}</p>
                    @endif

                    {{-- Sobreuso: otra toma de un momento ya tomado. Solo si hay alguna --}}
                    @php $conExtras = $medicamentos->filter(fn ($m) => $m['extras'] > 0); @endphp
                    @if ($conExtras->isNotEmpty())
                        <p class="mt-4 flex items-start gap-2 rounded-xl bg-[#FFF8EB] px-5 py-3 text-[17px] text-[#92400E]">
                            <x-lucide-triangle-alert class="mt-1 size-5 shrink-0" aria-hidden="true" />
                            <span><strong>{{ __('Sobreuso/dosis extra:') }}</strong> {{ $conExtras->map(fn ($m) => $nombresMedicamentos[$m['tratamiento']->id].' ('.trans_choice(':count dosis|:count dosis', $m['extras']).')')->join(', ') }}</span>
                        </p>
                    @endif

                    <div class="mt-8 grid grid-cols-1 gap-8 xl:grid-cols-2">
                        {{-- Intervenciones realizadas: solo lo que Adhere (el asistente) trabajó con el paciente --}}
                        <div>
                            <h3 class="font-sans text-xl font-bold text-texto uppercase">{{ __('Intervenciones realizadas') }}</h3>
                            <div class="mt-4 rounded-2xl bg-[#F0F4F9] px-7 py-6">
                                @if ($informe['intervenciones']->isEmpty())
                                    <p class="text-muted">{{ __('Todavía no hay intervenciones registradas.') }}</p>
                                @else
                                    <ul class="list-disc space-y-3 pl-5 text-[17px]">
                                        @foreach ($informe['intervenciones'] as $i)
                                            <li>
                                                {{ $i->texto }}
                                                <span class="text-sm text-muted tnum">· {{ $i->fecha->format('j/n/Y') }}@if ($i->tratamiento) · {{ $i->tratamiento->farmaco->nombre_comercial }}@endif</span>
                                            </li>
                                        @endforeach
                                    </ul>
                                @endif
                            </div>
                        </div>

                        {{-- Sugerencias para el facultativo: las del asistente (todas sus detecciones) y las del catálogo de barreras --}}
                        <div>
                            <h3 class="font-sans text-xl font-bold text-texto uppercase">{{ __('Sugerencias para el facultativo') }}</h3>
                            <div class="mt-4 rounded-2xl bg-[#F0F4F9] px-7 py-6">
                                @if ($informe['sugerencias']->isEmpty() && $sugerencias->isEmpty())
                                    <p class="text-muted">{{ __('Sin sugerencias por ahora.') }}</p>
                                @else
                                    <ul class="list-disc space-y-3 pl-5 text-[17px]">
                                        @foreach ($informe['sugerencias'] as $s)
                                            <li>
                                                <strong>{{ $s['medicamento'] ?? __('Sin medicamento identificado') }} · {{ $s['subbarrera'] }} <span class="tnum">(x{{ $s['veces'] }})</span>:</strong>
                                                {{ $s['recomendacion'] ?? __('El asistente no indicó una recomendación. Valorar abordarlo en la próxima consulta.') }}
                                            </li>
                                        @endforeach
                                        @foreach ($sugerencias as $sugerencia)
                                            <li><strong>{{ $sugerencia['medicamento'] }}:</strong> {{ $sugerencia['texto'] }}</li>
                                        @endforeach
                                    </ul>
                                @endif
                            </div>
                        </div>
                    </div>
                </section>
            </div>

            {{-- Barreras por dimensión OMS + notas clínicas (PRD §5.9) --}}
            <section class="grid grid-cols-1 gap-8 xl:grid-cols-2">
                <div>
                    <h2 class="font-sans text-2xl font-bold tracking-tight text-texto uppercase">{{ __('Barreras por dimensión OMS') }}</h2>
                    @php $maximo = max(1, $dimensiones->max('total')); @endphp
                    <ul class="mt-6 space-y-4 rounded-2xl border border-borde px-8 py-6">
                        @foreach ($dimensiones as $fila)
                            <li>
                                <div class="flex justify-between"><span class="{{ $fila['total'] ? 'font-medium' : 'text-muted' }}">{{ $fila['dimension']?->etiqueta() ?? __('Sin clasificar') }}</span><span class="font-bold tnum">{{ $fila['total'] }}</span></div>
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
    </div>
</x-layouts.clinico>

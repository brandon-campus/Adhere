<x-layouts.paciente :titulo="__('Tratamiento')" pestana="tratamiento">
    @php
        $dias = [
            1 => [__('L'), __('Lunes')], 2 => [__('M'), __('Martes')], 3 => [__('X'), __('Miércoles')], 4 => [__('J'), __('Jueves')],
            5 => [__('V'), __('Viernes')], 6 => [__('S'), __('Sábado')], 7 => [__('D'), __('Domingo')],
        ];
        $secciones = [
            ['para_que_sirve', __('¿Para qué sirve?'), 'circle-help'],
            ['si_no_lo_tomo', __('Qué ocurre si no lo tomo'), 'calendar-x'],
            ['como_se_administra', __('Cómo se administra'), 'clipboard-list'],
            ['efectos_secundarios', __('Efectos secundarios'), 'shield-alert'],
            ['otras_formas', __('Otras formas farmacéuticas'), 'layers'],
        ];
        $indice = $actual ? $tratamientos->search(fn ($t) => $t->id === $actual->id) : 0;
        $anterior = $tratamientos->count() > 1 ? $tratamientos[($indice - 1 + $tratamientos->count()) % $tratamientos->count()] : null;
        $siguiente = $tratamientos->count() > 1 ? $tratamientos[($indice + 1) % $tratamientos->count()] : null;
        $pauta = $actual?->pautaVigente;
        $farmaco = $actual?->farmaco;
        $pendienteRevision = $farmaco?->pendiente_revision;
        // Se abre "Modificar horario de las tomas" si hubo errores o si viene del aviso "Tu profesional ha actualizado…" (?alarmas=1).
        $hojaInicial = $errors->hasAny(['horas', 'horas.*', 'horas_momentos', 'horas_momentos.*'])
            || (request()->boolean('alarmas') && $pauta !== null) ? 'alarmas' : null;
        // Pauta indicada por el profesional (Mañana · Tarde · Noche): el paciente solo elige la hora de cada momento.
        $porMomentos = (bool) $pauta?->porMomentos();
        // A demanda: sin horario ni alarmas; las tomas se registran desde "Registrar toma".
        $aDemanda = (bool) $pauta?->a_demanda;
        $hojaInicial = $aDemanda ? null : $hojaInicial;
        // Cantidad por toma: una sola si es igual en todos los momentos; si no, la de cada uno.
        $cantidades = $porMomentos ? collect(\App\Support\Momentos::MOMENTOS)->filter(fn ($m) => isset($pauta->momentos[$m]))->mapWithKeys(fn ($m) => [$m => (float) $pauta->momentos[$m]['cantidad']]) : collect();
        $cantidadUnica = $cantidades->unique()->count() <= 1;
    @endphp

    <div x-data="{ hoja: @js($hojaInicial) }" @keydown.escape.window="hoja = null">
        <h1 class="sr-only">{{ __('Tratamiento') }}</h1>

        @if (! $actual)
            <div class="space-y-4 px-5 pt-5 pb-6 lg:px-0 lg:pt-10">
                <p class="card p-5 text-muted">{{ __('No tienes medicamentos activos.') }}</p>
                <x-paciente.suplementos :$suplementos />
            </div>
        @else
            <div class="space-y-4 px-5 pt-5 pb-6 lg:px-0 lg:pt-10">
                {{-- Selector de medicamento --}}
                <section class="flex items-center gap-2">
                    @if ($anterior)
                        <a href="{{ route('paciente.tratamiento', ['t' => $anterior->id]) }}" wire:navigate class="btn-secundario size-12 shrink-0 px-0" aria-label="{{ __('Medicamento anterior') }}"><x-lucide-chevron-left class="size-5" aria-hidden="true" /></a>
                    @endif
                    <div class="flex-1 text-center">
                        <h2 class="flex items-center justify-center gap-2 text-base font-bold uppercase">
                            <x-lucide-pill class="size-5 text-salud-600" aria-hidden="true" />{{ $farmaco->nombre_comercial }}
                        </h2>
                        <p class="text-muted">
                            {{ collect([$actual->concentracionVigente(), $actual->formaYMarca()])->filter()->join(' · ') }}
                        </p>
                        @if ($tratamientos->count() > 1)
                            <p class="mt-1 text-sm text-muted">{{ __(':actual de :total', ['actual' => $indice + 1, 'total' => $tratamientos->count()]) }}</p>
                        @endif
                    </div>
                    @if ($siguiente)
                        <a href="{{ route('paciente.tratamiento', ['t' => $siguiente->id]) }}" wire:navigate class="btn-secundario size-12 shrink-0 px-0" aria-label="{{ __('Medicamento siguiente') }}"><x-lucide-chevron-right class="size-5" aria-hidden="true" /></a>
                    @endif
                </section>

                <div class="grid gap-4 lg:grid-cols-[minmax(0,1fr)_20rem] lg:items-start lg:gap-6">
                    <div class="space-y-4">
                        @if ($pendienteRevision)
                            <div class="flex gap-3 rounded-card border border-borde bg-white p-4">
                                <x-lucide-info class="mt-0.5 size-5 shrink-0 text-navy" aria-hidden="true" />
                                <p>{{ __('Tu profesional sanitario revisará este medicamento. Cuando lo haga, aquí verás su información.') }}</p>
                            </div>
                        @else
                            {{-- Información del fármaco --}}
                            <section class="card divide-y divide-borde overflow-hidden" aria-label="{{ __('Información del medicamento') }}">
                                @foreach ($secciones as [$campo, $titulo, $icono])
                                    @if (filled($farmaco->{$campo}))
                                        <details class="group">
                                            <summary class="flex min-h-14 cursor-pointer list-none items-center gap-3 px-4 font-semibold text-navy hover:bg-fondo">
                                                <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-fondo"><x-dynamic-component :component="'lucide-'.$icono" class="size-4" aria-hidden="true" /></span>
                                                <span class="flex-1">{{ $titulo }}</span>
                                                <x-lucide-chevron-down class="size-5 text-muted transition group-open:rotate-180" aria-hidden="true" />
                                            </summary>
                                            <p class="px-4 pt-1 pb-4 pl-15 whitespace-pre-line">{{ $farmaco->{$campo} }}</p>
                                        </details>
                                    @endif
                                @endforeach
                                @if ($farmaco->revisado_at || $farmaco->fuente)
                                    <p class="px-4 py-3 text-sm text-muted">
                                        {{ collect([$farmaco->revisado_at ? __('Información revisada el :fecha', ['fecha' => $farmaco->revisado_at->format('d/m/Y')]) : null, $farmaco->fuente])->filter()->join(' · ') }}
                                    </p>
                                @endif
                            </section>
                        @endif
                    </div>

                    <div class="space-y-4 lg:sticky lg:top-10">
                        {{-- Inventario --}}
                        <section class="card p-4" aria-labelledby="titulo-inv" x-data="{ editando: @js($actual->inventario === null || $errors->has('inventario')) }">
                            <div class="flex items-center gap-3">
                                <span class="flex size-8 items-center justify-center rounded-full bg-fondo text-navy"><x-lucide-package class="size-4" aria-hidden="true" /></span>
                                <h2 id="titulo-inv" class="flex-1 font-sans text-base font-semibold text-navy">{{ __('Inventario') }}</h2>
                            </div>
                            @if ($actual->inventario !== null)
                                <div x-show="!editando" class="mt-3 flex items-end justify-between gap-3">
                                    <p>
                                        <span class="tnum font-display text-3xl font-bold text-navy">{{ $actual->inventario }}</span>
                                        {{ trans_choice('unidad|unidades', $actual->inventario) }}
                                        @if ($diasInventario !== null)
                                            <span class="block {{ $diasInventario < $umbralInventario ? 'font-semibold text-[#A15C00]' : 'text-muted' }}">{{ trans_choice('Para :count día|Para :count días', $diasInventario) }}</span>
                                        @endif
                                    </p>
                                    <button type="button" class="btn-secundario" @click="editando = true">{{ __('Actualizar') }}</button>
                                </div>
                            @endif
                            <form x-show="editando" method="POST" action="{{ route('paciente.tratamientos.inventario', $actual) }}" class="mt-3">
                                @csrf
                                @method('PUT')
                                <label for="inventario" class="campo-label text-sm">{{ __('¿Cuántas unidades tienes ahora?') }}</label>
                                <div class="flex gap-2">
                                    <input id="inventario" name="inventario" type="number" min="0" inputmode="numeric" class="campo tnum" value="{{ old('inventario', $actual->inventario) }}" required>
                                    <button type="submit" class="btn-primario shrink-0">{{ __('Guardar') }}</button>
                                </div>
                                @error('inventario') <p class="campo-error" role="alert">{{ $message }}</p> @enderror
                                <p class="mt-2 text-sm text-muted">{{ __('Te avisamos cuando se estén terminando.') }}</p>
                            </form>
                        </section>

                        @unless ($aDemanda)
                            <button type="button" class="btn-aviso min-h-14 w-full" @click="hoja = 'olvido'"><x-lucide-triangle-alert class="size-5" aria-hidden="true" />{{ __('He olvidado una toma') }}</button>
                            <button type="button" class="btn-secundario min-h-14 w-full" @click="hoja = 'alarmas'"><x-lucide-clock class="size-5" aria-hidden="true" />{{ __('Modificar horario de las tomas') }}</button>
                        @endunless

                        <x-paciente.suplementos :$suplementos :tratamiento="$actual" />

                        {{-- Mi pauta: cuánto y cada cuánto --}}
                        @if ($pauta)
                            <section class="card p-4" aria-labelledby="titulo-pauta">
                                <h2 id="titulo-pauta" class="font-sans text-base font-semibold text-navy">{{ __('Mi pauta') }}</h2>
                                @if ($aDemanda)
                                    <p class="mt-2 text-lg font-bold text-navy">{{ __('A demanda') }}</p>
                                    <p class="text-sm text-muted">{{ __('Sin horario fijo: registra cada toma desde «Registrar toma» cuando la uses.') }}</p>
                                @else
                                    <dl class="mt-2 space-y-2">
                                        <div class="flex justify-between gap-3">
                                            <dt class="text-muted">{{ __('En cada toma') }}</dt>
                                            <dd class="text-right font-semibold">
                                                @if ($cantidadUnica)
                                                    {{ $actual->dosis($cantidades->first()) }}
                                                @else
                                                    @foreach ($cantidades as $momento => $cantidad)
                                                        <span class="block">{{ \App\Support\Momentos::etiqueta($momento) }}: {{ $actual->dosis($cantidad) }}</span>
                                                    @endforeach
                                                @endif
                                            </dd>
                                        </div>
                                        <div class="flex justify-between gap-3">
                                            <dt class="text-muted">{{ __('Frecuencia') }}</dt>
                                            <dd class="text-right font-semibold">{{ $pauta->frecuencia() }}</dd>
                                        </div>
                                        @if (count($pauta->dias) < 7)
                                            <div class="flex justify-between gap-3">
                                                <dt class="text-muted">{{ __('Días') }}</dt>
                                                <dd class="text-right font-semibold">{{ collect($pauta->dias)->map(fn ($d) => $dias[$d][1])->join(', ') }}</dd>
                                            </div>
                                        @endif
                                        @if ($pauta->fin)
                                            <div class="flex justify-between gap-3">
                                                <dt class="text-muted">{{ __('Hasta') }}</dt>
                                                <dd class="text-right font-semibold tnum">{{ $pauta->fin->format('d/m/Y') }}</dd>
                                            </div>
                                        @endif
                                    </dl>
                                @endif
                            </section>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Hoja: He olvidado una toma --}}
            <template x-if="hoja === 'olvido'">
                <div>
                    <div class="velo" @click="hoja = null"></div>
                    <div class="hoja max-h-[85dvh] overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="titulo-olvido" x-trap.noscroll="true">
                        <div class="flex items-center justify-between">
                            <h2 id="titulo-olvido" class="text-xl font-bold">{{ __('He olvidado una toma') }}</h2>
                            <button type="button" class="flex size-11 items-center justify-center rounded-full hover:bg-fondo" @click="hoja = null" aria-label="{{ __('Cerrar') }}"><x-lucide-x class="size-5" aria-hidden="true" /></button>
                        </div>
                        @if (filled($farmaco->dosis_olvidada))
                            <div class="mt-3 rounded-lg bg-aviso-50 p-4">
                                <h3 class="font-sans font-bold text-navy">{{ __('Qué hacer si olvidas una dosis de :medicamento', ['medicamento' => $farmaco->nombre_comercial]) }}</h3>
                                <p class="mt-1 whitespace-pre-line">{{ $farmaco->dosis_olvidada }}</p>
                            </div>
                        @endif
                        <h3 class="mt-5 font-sans font-bold text-navy">{{ __('Tomas sin registrar') }}</h3>
                        <ul class="mt-2 space-y-3">
                            @forelse ($olvidadas as $toma)
                                <li class="rounded-xl border border-borde p-3">
                                    <p class="font-semibold">{{ $toma->programada_para->isToday() ? __('Hoy') : __('Ayer') }} · <span class="tnum">{{ $toma->programada_para->format('H:i') }}</span></p>
                                    <div class="mt-2 grid grid-cols-2 gap-2">
                                        <form method="POST" action="{{ route('paciente.tomas.tomada', $toma) }}">
                                            @csrf
                                            <input type="hidden" name="volver" value="tratamiento">
                                            <button type="submit" class="btn-primario min-h-12 w-full px-3 text-sm">{{ __('La he tomado ahora') }}</button>
                                        </form>
                                        <a href="{{ route('paciente.tomas.barreras', $toma) }}" class="btn-aviso min-h-12 px-3 text-sm">{{ __('No la tomé') }}</a>
                                    </div>
                                </li>
                            @empty
                                <li class="text-muted">{{ __('No tienes tomas sin registrar de este medicamento desde ayer.') }}</li>
                            @endforelse
                        </ul>
                    </div>
                </div>
            </template>

            {{-- Hoja: Modificar horario de las tomas (solo las horas) --}}
            <template x-if="hoja === 'alarmas'">
                <div>
                    <div class="velo" @click="hoja = null"></div>
                    <form method="POST" action="{{ route('paciente.tratamientos.pauta', $actual) }}" class="hoja max-h-[90dvh] overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="titulo-alarmas" x-trap.noscroll="true"
                          x-data="{ horas: @js(old('horas', $pauta?->horas ?? ['08:00'])) }">
                        @csrf
                        @method('PUT')
                        <div class="flex items-center justify-between">
                            <div>
                                <h2 id="titulo-alarmas" class="text-xl font-bold">{{ __('Modificar horario de las tomas') }}</h2>
                                <p class="text-muted">{{ $farmaco->nombre_comercial }}</p>
                            </div>
                            <button type="button" class="flex size-11 items-center justify-center rounded-full hover:bg-fondo" @click="hoja = null" aria-label="{{ __('Cerrar') }}"><x-lucide-x class="size-5" aria-hidden="true" /></button>
                        </div>

                        @if ($porMomentos)
                            {{-- Pauta del profesional: una hora por momento con dosis; las unidades no se cambian aquí --}}
                            <fieldset class="mt-4">
                                <legend class="campo-label">{{ __('¿A qué hora la tomas?') }}</legend>
                                <span class="campo-ayuda">{{ __('Referencia orientativa para el aviso; no tiene que ser exacta.') }}</span>
                                <div class="space-y-2">
                                    @foreach (\App\Support\Momentos::MOMENTOS as $momento)
                                        @php $datosMomento = $pauta->momentos[$momento] ?? null; @endphp
                                        @continue(! $datosMomento)
                                        <div class="grid grid-cols-[1fr_8rem] items-center gap-3">
                                            <label for="hm-{{ $momento }}" class="font-semibold text-navy">
                                                {{ \App\Support\Momentos::etiqueta($momento) }}
                                                <span class="block text-sm font-normal text-muted">{{ $actual->dosis((float) $datosMomento['cantidad']) }}</span>
                                            </label>
                                            <input type="time" id="hm-{{ $momento }}" name="horas_momentos[{{ $momento }}]" class="campo tnum" required
                                                   value="{{ old("horas_momentos.{$momento}", $datosMomento['hora']) }}">
                                        </div>
                                    @endforeach
                                </div>
                                @error('horas_momentos')<p class="campo-error">{{ $message }}</p>@enderror
                            </fieldset>
                        @else
                        <div class="mt-4">
                            <span class="campo-label">{{ __('Horas') }}</span>
                            <span class="campo-ayuda">{{ __('Referencia orientativa para el aviso; no tiene que ser exacta.') }}</span>
                            <div class="space-y-2">
                                <template x-for="(h, i) in horas" :key="i">
                                    <div class="flex gap-2">
                                        <input type="time" name="horas[]" class="campo tnum" x-model="horas[i]" :aria-label="`{{ __('Hora') }} ${i + 1}`" required>
                                        <button type="button" x-show="horas.length > 1" class="btn-secundario size-12 shrink-0 px-0" @click="horas.splice(i, 1)" aria-label="{{ __('Quitar hora') }}"><x-lucide-x class="size-5" aria-hidden="true" /></button>
                                    </div>
                                </template>
                            </div>
                            <button type="button" class="mt-2 flex min-h-12 w-full items-center justify-center gap-2 rounded-xl border-2 border-dashed border-[#B8C2D0] font-semibold text-navy" @click="horas.push('20:00')"><x-lucide-plus class="size-4" aria-hidden="true" />{{ __('Añadir hora') }}</button>
                        </div>
                        @endif

                        @if ($errors->any())
                            <ul class="mt-3" role="alert">
                                @foreach (collect($errors->messages())->flatten()->unique() as $mensaje)
                                    <li class="campo-error">{{ $mensaje }}</li>
                                @endforeach
                            </ul>
                        @endif

                        <div class="mt-6 grid grid-cols-2 gap-3">
                            <button type="button" class="btn-secundario" @click="hoja = null">{{ __('Cancelar') }}</button>
                            <button type="submit" class="btn-primario">{{ __('Guardar') }}</button>
                        </div>
                    </form>
                </div>
            </template>
        @endif
    </div>
</x-layouts.paciente>

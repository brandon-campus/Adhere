<x-layouts.paciente :titulo="__('Inicio')" pestana="inicio">
    @php
        $describir = fn ($toma) => [
            'id' => $toma->id,
            'nombre' => $toma->tratamiento->nombreConDosis(),
            'dosis' => $toma->dosis(),
            'hora' => $toma->programada_para->format('H:i'),
            // Instante programado (ms), para avisar si se registra lejos de la hora habitual.
            'programada' => $toma->programada_para->getTimestampMs(),
            'tomada' => route('paciente.tomas.tomada', $toma),
            'barreras' => route('paciente.tomas.barreras', $toma),
            // Ya tomada: registrar otra pide confirmación con el aviso único de duplicados.
            'registrada' => $toma->registrada_en?->format('H:i'),
            'aviso' => $toma->estado === \App\Enums\EstadoToma::Tomada ? \App\Http\Controllers\Paciente\TomaController::avisoYaRegistrada($toma) : null,
        ];
        // Próxima toma de otro día (hoy no queda ninguna): se puede registrar ya, tras confirmarlo.
        $cuandoAdelantada = fn ($toma) => $toma->programada_para->isTomorrow()
            ? __('mañana a las :hora', ['hora' => $toma->programada_para->format('H:i')])
            : __('el :dia a las :hora', ['dia' => $toma->programada_para->locale(app()->getLocale())->isoFormat('dddd D'), 'hora' => $toma->programada_para->format('H:i')]);
        $tomasModal = $candidatas->concat($repetibles)->map($describir)
            ->concat($proximas->map(fn ($toma) => [...$describir($toma), 'cuando' => $cuandoAdelantada($toma)]))
            ->keyBy('id');
        $duplicado = session('duplicado');
        $estadoInicial = match (true) {
            $duplicado !== null && $tomasModal->has($duplicado['toma']) => ['modal' => 'duplicado', 'toma' => $duplicado['toma'], 'aviso' => $duplicado['aviso']],
            $tomaAbierta !== null && $tomasModal->has($tomaAbierta) => ['modal' => 'toma', 'toma' => $tomaAbierta, 'aviso' => null],
            default => ['modal' => null, 'toma' => null, 'aviso' => null],
        };
    @endphp

    <div x-data="{
            tomas: @js($tomasModal),
            candidatas: @js($candidatas->pluck('id')),
            repetibles: @js($repetibles->pluck('id')),
            adelantables: @js($proximas->pluck('id')),
            modal: @js($estadoInicial['modal']),
            tomaId: @js($estadoInicial['toma']),
            aviso: @js($estadoInicial['aviso']),
            get toma() { return this.tomas[this.tomaId] ?? null },
            abrir(id) { this.tomaId = id; this.modal = 'toma' },
            {{-- Toma ya registrada: mismo aviso que el control de duplicados antes de registrar otra (extra). --}}
            repetir(id) { this.tomaId = id; this.aviso = this.tomas[id].aviso; this.modal = 'duplicado' },
            adelantar(id) { this.tomaId = id; this.modal = 'adelantada' },
            {{-- Con medicamentos a demanda o tomas ya registradas siempre se elige. --}}
            hayADemanda: @js($a_demanda->isNotEmpty()),
            registrar() { this.candidatas.length === 1 && !this.hayADemanda && !this.repetibles.length ? this.abrir(this.candidatas[0]) : this.modal = 'elegir' },
            cerrar() { this.modal = null; this.tomaId = null; this.aviso = null },
            {{-- Lejos de la hora habitual (antes o después) se pide confirmación, sin bloquear. --}}
            minutosAviso: @js(config('adhere.minutos_aviso_hora_habitual')),
            lejosDeSuHora(toma) { return Math.abs(Date.now() - toma.programada) > this.minutosAviso * 60000 },
            confirmarTomada(evento) {
                if (this.lejosDeSuHora(this.toma)) {
                    evento.preventDefault();
                    this.modal = 'lejos';
                }
            },
         }" @keydown.escape.window="cerrar()">

        <h1 class="sr-only">{{ __('Inicio') }}</h1>

        <div class="space-y-5 px-5 pt-5 pb-6 lg:pt-10 lg:grid lg:grid-cols-[minmax(0,1fr)_22rem] lg:items-start lg:gap-x-8 lg:gap-y-5 lg:space-y-0 lg:px-0 lg:[&>*]:col-start-1">
            {{-- Recordatorios: pide el permiso de avisos aquí mismo ("Ahora no" lo oculta 7 días) --}}
            <section x-data="recordatoriosMedicacion(@js(route('paciente.instalar')))" x-show="visible" x-cloak
                     class="rounded-card border border-[#C9D3DF] bg-[#E3E8EF] p-4" aria-labelledby="t-recordatorios">
                <div class="flex items-start gap-3">
                    <span class="flex size-11 shrink-0 items-center justify-center rounded-full bg-navy text-white"><x-lucide-bell class="size-5" aria-hidden="true" /></span>
                    <div class="flex-1">
                        <h2 id="t-recordatorios" class="font-bold text-navy">{{ __('Recordatorios de medicación') }}</h2>
                        <p class="text-sm text-muted" x-show="!bloqueado">{{ __('Para recibir tus recordatorios de medicación, por favor, activa las notificaciones.') }}</p>
                        <p class="text-sm text-muted" x-show="bloqueado" x-cloak role="alert">{{ __('Las notificaciones están bloqueadas en este navegador. Actívalas en los ajustes del navegador para Adhere.') }}</p>
                        <div class="mt-3 flex items-center gap-2">
                            <button type="button" class="btn-primario min-h-10 px-5 text-sm" @click="aceptar()" :disabled="activando" x-show="!bloqueado">{{ __('Aceptar') }}</button>
                            <button type="button" class="btn-texto min-h-10 text-sm text-muted" @click="ahoraNo()">{{ __('Ahora no') }}</button>
                        </div>
                    </div>
                </div>
            </section>

            {{-- Saludo: el nombre solo existe en este dispositivo --}}
            <section class="flex items-center gap-3" x-data="{ nombre: (() => { try { return localStorage.getItem('adhere.nombre') || '' } catch (e) { return '' } })() }">
                <span class="flex size-12 shrink-0 items-center justify-center rounded-full bg-salud font-display text-xl font-bold text-navy" aria-hidden="true" x-text="(nombre || 'A').charAt(0).toUpperCase()">A</span>
                <div>
                    <h2 class="text-xl font-bold" x-text="nombre ? @js(__('¡Hola, :nombre!')).replace(':nombre', nombre) : @js(__('¡Hola!'))">{{ __('¡Hola!') }}</h2>
                    <p class="text-muted">{{ ucfirst(now()->locale(app()->getLocale())->isoFormat(match (app()->getLocale()) { 'es' => 'dddd, D [de] MMMM', 'en' => 'dddd, D MMMM', default => 'dddd, D MMMM' })) }}</p>
                </div>
            </section>


            {{-- El profesional añadió o cambió un medicamento: el paciente elige la hora de cada momento --}}
            @foreach ($horas_por_confirmar as $tratamiento)
                <a href="{{ route('paciente.tratamiento', ['t' => $tratamiento->id, 'alarmas' => 1]) }}" wire:navigate
                   class="flex items-center gap-3 rounded-card border border-navy/20 bg-navy-50 p-3 pl-4 hover:border-navy/40">
                    <x-lucide-bell-ring class="size-5 shrink-0 text-navy" aria-hidden="true" />
                    <span class="flex-1">
                        <span class="block font-semibold text-navy">{{ __('Tu profesional ha actualizado :medicamento', ['medicamento' => $tratamiento->farmaco->nombre_comercial]) }}</span>
                        <span class="block text-sm text-muted">{{ __('Pauta :pauta. Elige a qué hora la tomas.', ['pauta' => $tratamiento->pautaVigente->corta()]) }}</span>
                    </span>
                    <x-lucide-chevron-right class="size-5 shrink-0 text-muted" aria-hidden="true" />
                </a>
            @endforeach

            {{-- Inventario bajo --}}
            @foreach ($inventario_bajo as $fila)
                <div class="flex items-start gap-3 rounded-card border border-mejorable/40 bg-mejorable-50 p-3 pl-4">
                    <x-lucide-package class="mt-0.5 size-5 text-[#A15C00]" aria-hidden="true" />
                    <p class="flex-1">{!! __(':medicamento: te quedan para :dias.', [
                        'medicamento' => '<strong>'.e($fila['tratamiento']->farmaco->nombre_comercial).'</strong>',
                        'dias' => '<strong>'.e(trans_choice(':count día|:count días', $fila['dias'])).'</strong>',
                    ]) !!}</p>
                </div>
            @endforeach

            {{-- Acción principal --}}
            @if ($registroDiario)
                <div>
                    <a href="{{ route('paciente.registro-diario') }}" class="btn-primario min-h-16 w-full text-lg shadow-card">
                        <x-lucide-pill class="size-6" aria-hidden="true" />{{ __('Registrar toma') }}
                    </a>
                    {{-- El listado del día no incluye las tomas a demanda ni las extra. --}}
                    @if ($a_demanda->isNotEmpty() || $repetibles->isNotEmpty() || $proximas->isNotEmpty())
                        <button type="button" class="btn-texto mt-1 w-full justify-center" @click="modal = 'elegir'">{{ __('Registrar una toma extra o a demanda') }}</button>
                    @endif
                </div>
            @else
                <button type="button" class="btn-primario min-h-16 w-full text-lg shadow-card" @click="registrar()">
                    <x-lucide-pill class="size-6" aria-hidden="true" />{{ __('Registrar toma') }}
                </button>
            @endif

            {{-- Adherencia del mes: anillo --}}
            <section class="card p-5 lg:sticky lg:top-10 lg:col-start-2! lg:row-span-6 lg:row-start-1" aria-labelledby="titulo-adherencia">
                <h2 id="titulo-adherencia" class="sr-only">{{ __('Tu adherencia este mes') }}</h2>
                @php
                    $sinDatos = $adherencia_mes['porcentaje'] === null;
                    // Con la cifra del grupo, los dos anillos van uno al lado del otro y más pequeños.
                    $conGrupo = $adherenciaOtras > 0;
                    $tamano = $conGrupo ? 'size-36' : 'size-44';
                @endphp
                <div class="{{ $conGrupo ? 'grid grid-cols-2 items-start gap-3' : '' }}">
                    <div class="flex flex-col items-center">
                        <div class="relative {{ $tamano }}">
                            <svg viewBox="0 0 120 120" class="{{ $tamano }} -rotate-90" aria-hidden="true">
                                <circle cx="60" cy="60" r="52" fill="none" stroke="#E5EBF2" stroke-width="12"/>
                                @unless ($sinDatos)
                                    <circle cx="60" cy="60" r="52" fill="none" stroke="#4FA82B" stroke-width="12" stroke-linecap="round"
                                            stroke-dasharray="{{ round($adherencia_mes['porcentaje'] / 100 * 326.7, 1) }} 326.7"/>
                                @endunless
                            </svg>
                            <div class="absolute inset-0 flex flex-col items-center justify-center px-6 text-center">
                                @unless ($conGrupo)
                                    <span class="text-[0.7rem] leading-tight font-semibold tracking-wide text-muted uppercase">{{ __('Tu adherencia de este mes') }}</span>
                                @endunless
                                @if ($sinDatos)
                                    <span class="mt-1 font-display {{ $conGrupo ? 'text-base' : 'text-xl' }} font-bold text-muted">{{ __('Sin datos') }}</span>
                                @else
                                    <span class="tnum mt-0.5 font-display {{ $conGrupo ? 'text-3xl' : 'text-4xl' }} font-bold text-navy">{{ $adherencia_mes['porcentaje'] }}%</span>
                                @endif
                            </div>
                        </div>
                        @if ($conGrupo)
                            <p class="mt-2 text-center text-sm leading-tight font-semibold text-muted">{{ __('Tu adherencia de este mes') }}</p>
                        @endif
                        <p class="mt-3 text-center text-muted">
                            @if ($sinDatos)
                                {{ __('Todavía no hay tomas registradas este mes.') }}
                            @else
                                {!! __('Has tomado :tomadas de :total tomas.', [
                                    'tomadas' => '<span class="tnum font-semibold text-texto">'.$adherencia_mes['tomadas'].'</span>',
                                    'total' => '<span class="tnum font-semibold text-texto">'.$adherencia_mes['total'].'</span>',
                                ]) !!}
                            @endif
                        </p>
                        <a href="{{ route('paciente.adherencia') }}" wire:navigate class="btn-texto mt-1">{{ __('Ver gráfico mensual') }}<x-lucide-chevron-right class="size-4" aria-hidden="true" /></a>
                    </div>

                    {{-- Cifra fija que indica la clienta (Configuración): no sale de los datos de la app. Mismo verde que el anillo propio. --}}
                    @if ($conGrupo)
                        <div class="flex flex-col items-center">
                            <div class="relative {{ $tamano }}">
                                <svg viewBox="0 0 120 120" class="{{ $tamano }} -rotate-90" aria-hidden="true">
                                    <circle cx="60" cy="60" r="52" fill="none" stroke="#E5EBF2" stroke-width="12"/>
                                    <circle cx="60" cy="60" r="52" fill="none" stroke="#4FA82B" stroke-width="12" stroke-linecap="round"
                                            stroke-dasharray="{{ round($adherenciaOtras / 100 * 326.7, 1) }} 326.7"/>
                                </svg>
                                <span class="tnum absolute inset-0 flex items-center justify-center font-display text-3xl font-bold text-navy">{{ $adherenciaOtras }}%</span>
                            </div>
                            <h2 class="mt-2 text-center font-sans text-sm leading-tight font-semibold text-muted">{{ __('Otras personas con medicación similar') }}</h2>
                            @if ($fuenteOtras)
                                <p class="mt-1 text-center text-sm text-muted">{{ __('Fuente: :fuente', ['fuente' => $fuenteOtras]) }}</p>
                            @endif
                        </div>
                    @endif
                </div>
            </section>

            {{-- Próximas tomas --}}
            <section aria-labelledby="titulo-proximas">
                <h2 id="titulo-proximas" class="mb-2 text-lg font-bold">{{ __('Próximas tomas') }}</h2>
                @forelse ($pendientes as $toma)
                    {{-- Todas se pueden registrar a cualquier hora (la hora es la de la alarma). --}}
                    <button type="button" @click="abrir({{ $toma->id }})"
                        class="card mb-2 flex min-h-16 w-full items-center gap-3 p-3 text-left hover:border-navy/40">
                        <span class="flex size-11 shrink-0 items-center justify-center rounded-full bg-navy-50 text-navy"><x-lucide-pill class="size-5" aria-hidden="true" /></span>
                        <span class="flex-1">
                            <span class="block font-bold text-navy">{{ $toma->tratamiento->nombreConDosis() }}</span>
                            <span class="block text-muted">{{ $toma->dosis() }}</span>
                        </span>
                        <span class="text-right">
                            <span class="tnum block font-semibold text-navy">{{ $toma->programada_para->format('H:i') }}</span>
                            @if ($toma->programada_para->isPast())
                                <span class="block text-sm font-semibold text-[#A15C00]">{{ __('Sin registrar') }}</span>
                            @endif
                        </span>
                    </button>
                @empty
                    <div class="card p-4">
                        @if ($terminados->isNotEmpty())
                            <x-paciente.tratamiento-terminado :terminados="$terminados" />
                        @else
                            <p class="text-muted">{{ __('No te quedan tomas hoy.') }}</p>
                        @endif
                        @if ($proximas->isNotEmpty())
                            @php $cuando = $proximas->first()->programada_para; @endphp
                            <p class="mt-2 flex items-start gap-2 font-semibold text-navy">
                                <x-lucide-clock class="mt-0.5 size-5 shrink-0" aria-hidden="true" />
                                <span>
                                    {{ __('Próxima toma: :dia · :hora', [
                                        'dia' => $cuando->isTomorrow() ? __('mañana') : $cuando->locale(app()->getLocale())->isoFormat('dddd D'),
                                        'hora' => $cuando->format('H:i'),
                                    ]) }}
                                    <span class="block font-normal text-muted">{{ $proximas->map(fn ($t) => $t->tratamiento->farmaco->nombre_comercial)->unique()->join(', ') }}</span>
                                </span>
                            </p>
                        @endif
                    </div>
                @endforelse
            </section>

            {{-- Vídeo tutorial (configurable en administración) --}}
            @if ($videoTutorial)
                <a href="{{ $videoTutorial }}" target="_blank" rel="noopener" class="flex min-h-16 items-center gap-3 rounded-card border border-borde bg-[#F0F4F9] px-4 py-3 hover:bg-[#E3E9F1]">
                    <span class="flex size-11 shrink-0 items-center justify-center rounded-full bg-white text-navy"><x-lucide-video class="size-5" aria-hidden="true" /></span>
                    <span class="flex-1">
                        <span class="block font-bold text-navy uppercase">{{ __('¿Cómo se usa Adhere?') }}</span>
                        <span class="block text-sm text-muted">{{ __('Ver vídeo tutorial') }}</span>
                    </span>
                    <x-lucide-external-link class="size-4 text-muted" aria-hidden="true" />
                </a>
            @endif

            {{-- Registradas hoy --}}
            @if ($registradas->isNotEmpty())
                <section aria-labelledby="titulo-registradas">
                    <h2 id="titulo-registradas" class="mb-2 text-lg font-bold">{{ __('Registradas hoy') }}</h2>
                    <ul class="card divide-y divide-borde">
                        @foreach ($registradas as $toma)
                            @php $tomada = $toma->estado === \App\Enums\EstadoToma::Tomada; @endphp
                            <li class="flex min-h-14 items-center gap-3 px-4 py-2">
                                <span class="flex size-8 shrink-0 items-center justify-center rounded-full {{ $tomada ? 'bg-ok-50 text-ok' : 'bg-aviso-50 text-[#A15C00]' }}">
                                    @if ($tomada) <x-lucide-check class="size-4 stroke-3" aria-hidden="true" /> @else <x-lucide-x class="size-4 stroke-3" aria-hidden="true" /> @endif
                                </span>
                                <span class="flex-1"><span class="font-semibold text-navy">{{ $toma->tratamiento->nombreConDosis() }}</span> <span class="text-muted">· {{ $toma->programada_para->format('H:i') }}</span></span>
                                <span class="text-sm text-muted">{{ match (true) {
                                    $toma->extra => __('Toma extra :hora', ['hora' => $toma->registrada_en->format('H:i')]),
                                    $tomada => __('Tomada :hora', ['hora' => $toma->registrada_en->format('H:i')]),
                                    default => __('No tomada'),
                                } }}</span>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif
        </div>

        {{-- Hoja: elegir toma --}}
        <template x-if="modal === 'elegir'">
            <div>
                <div class="velo" @click="cerrar()"></div>
                <div class="hoja" role="dialog" aria-modal="true" aria-labelledby="titulo-elegir" x-trap.noscroll="true">
                    <div class="flex items-center justify-between">
                        <h2 id="titulo-elegir" class="text-xl font-bold">{{ __('¿Qué toma quieres registrar?') }}</h2>
                        <button type="button" class="flex size-11 items-center justify-center rounded-full hover:bg-fondo" @click="cerrar()" aria-label="{{ __('Cerrar') }}"><x-lucide-x class="size-5" aria-hidden="true" /></button>
                    </div>
                    <ul class="mt-4 space-y-2" x-show="candidatas.length">
                        <template x-for="id in candidatas" :key="id">
                            <li><button type="button" class="opcion" @click="abrir(id)">
                                <span><span x-text="tomas[id].nombre"></span> <span class="font-normal text-muted" x-text="'· ' + tomas[id].dosis"></span></span>
                                <span class="tnum" x-text="tomas[id].hora"></span>
                            </button></li>
                        </template>
                    </ul>
                    @if ($a_demanda->isNotEmpty())
                        {{-- A demanda: un toque registra la toma ahora --}}
                        <ul class="mt-2 space-y-2">
                            @foreach ($a_demanda as $tratamiento)
                                <li>
                                    <form method="POST" action="{{ route('paciente.tomas.a-demanda', $tratamiento) }}">
                                        @csrf
                                        <button type="submit" class="opcion">
                                            <span>{{ $tratamiento->nombreConDosis() }} <span class="font-normal text-muted">· {{ $tratamiento->dosis((float) $tratamiento->cantidad) }}</span></span>
                                            <span class="font-normal text-muted">{{ __('A demanda') }}</span>
                                        </button>
                                    </form>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                    {{-- Ya registradas hoy: registrar otra toma (extra) tras confirmarlo --}}
                    <div x-show="repetibles.length" class="mt-4">
                        <p class="text-sm font-semibold text-muted">{{ __('Ya registradas hoy') }}</p>
                        <ul class="mt-2 space-y-2">
                            <template x-for="id in repetibles" :key="id">
                                <li><button type="button" class="opcion" @click="repetir(id)">
                                    <span><span x-text="tomas[id].nombre"></span> <span class="font-normal text-muted" x-text="'· ' + tomas[id].dosis"></span></span>
                                    <span class="font-normal text-muted tnum" x-text="@js(__('Tomada :hora')).replace(':hora', tomas[id].registrada)"></span>
                                </button></li>
                            </template>
                        </ul>
                    </div>
                    {{-- Hoy no queda ninguna: la próxima toma, con confirmación --}}
                    <div x-show="adelantables.length" class="mt-4">
                        <p class="flex items-start gap-2 rounded-xl bg-fondo p-3 text-muted">
                            <x-lucide-info class="mt-0.5 size-5 shrink-0" aria-hidden="true" />{{ __('Hoy no te quedan tomas. Si ya tomaste la siguiente, puedes registrarla ahora.') }}
                        </p>
                        <p class="mt-4 text-sm font-semibold text-muted">{{ __('Próxima toma') }}</p>
                        <ul class="mt-2 space-y-2">
                            <template x-for="id in adelantables" :key="id">
                                <li class="flex flex-wrap items-center justify-between gap-3 rounded-xl border-2 border-borde px-4 py-3">
                                    <span>
                                        <span class="block font-bold text-navy"><span x-text="tomas[id].nombre"></span> <span class="font-normal text-muted" x-text="'· ' + tomas[id].dosis"></span></span>
                                        <span class="flex items-center gap-1.5 text-muted"><x-lucide-clock class="size-4" aria-hidden="true" /><span x-text="tomas[id].cuando"></span></span>
                                    </span>
                                    <button type="button" class="btn-secundario min-h-11 text-sm" @click="adelantar(id)"
                                            :aria-label="@js(__('Registrar ahora :medicamento')).replace(':medicamento', tomas[id].nombre)">
                                        <x-lucide-check class="size-4" aria-hidden="true" />{{ __('Registrar ahora') }}
                                    </button>
                                </li>
                            </template>
                        </ul>
                    </div>
                    <div x-show="!candidatas.length && !hayADemanda && !repetibles.length && !adelantables.length" class="mt-4">
                        @if ($terminados->isNotEmpty())
                            <x-paciente.tratamiento-terminado :terminados="$terminados" />
                        @else
                            <p>{{ __('Ahora no tienes ninguna toma para registrar.') }}</p>
                        @endif
                    </div>
                </div>
            </div>
        </template>

        {{-- Modal: ¿Tomaste X? --}}
        <template x-if="modal === 'toma' && toma">
            <div>
                <div class="velo" @click="cerrar()"></div>
                <div class="modal pointer-events-none">
                    <div class="card pointer-events-auto w-full max-w-sm p-5 shadow-flotante" role="dialog" aria-modal="true" aria-labelledby="titulo-toma">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <h2 id="titulo-toma" class="text-xl font-bold" x-text="@js(__('¿Tomaste :medicamento?')).replace(':medicamento', toma.nombre)"></h2>
                                <p class="mt-1 text-muted"><span x-text="toma.dosis"></span> · <span class="tnum" x-text="toma.hora"></span></p>
                            </div>
                            <button type="button" class="-mt-1 -mr-1 flex size-11 shrink-0 items-center justify-center rounded-full hover:bg-fondo" @click="cerrar()" aria-label="{{ __('Cerrar') }}"><x-lucide-x class="size-5" aria-hidden="true" /></button>
                        </div>
                        <div class="mt-5 grid grid-cols-2 gap-3">
                            <form method="POST" :action="toma.tomada">
                                @csrf
                                <button type="submit" class="btn-primario min-h-14 w-full text-lg" x-init="$el.focus()" @click="confirmarTomada($event)">{{ __('Sí') }}</button>
                            </form>
                            <a :href="toma.barreras" class="btn-aviso min-h-14 text-lg">{{ __('No la tomé') }}</a>
                        </div>
                    </div>
                </div>
            </div>
        </template>

        {{-- Modal: registro lejos de la hora habitual (aviso que no bloquea) --}}
        <template x-if="modal === 'lejos' && toma">
            <div>
                <div class="velo" @click="cerrar()"></div>
                <div class="modal pointer-events-none">
                    <div class="card pointer-events-auto w-full max-w-sm p-5 shadow-flotante" role="alertdialog" aria-modal="true" aria-labelledby="titulo-lejos" aria-describedby="texto-lejos">
                        <h2 id="titulo-lejos" class="flex items-center gap-2 text-xl font-bold">
                            <x-lucide-clock class="size-6 shrink-0 text-[#A15C00]" aria-hidden="true" /><span x-text="toma.nombre"></span>
                        </h2>
                        <p id="texto-lejos" class="mt-2 text-lg" x-text="@js(__('Tu hora habitual es a las :hora. ¿Quieres registrarla ahora?')).replace(':hora', toma.hora)"></p>
                        <div class="mt-5 grid gap-3">
                            <form method="POST" :action="toma.tomada">
                                @csrf
                                <button type="submit" class="btn-primario min-h-14 w-full text-lg" x-init="$el.focus()">{{ __('Sí, registrar') }}</button>
                            </form>
                            <button type="button" class="btn-secundario min-h-14" @click="cerrar()">{{ __('Cancelar') }}</button>
                        </div>
                    </div>
                </div>
            </div>
        </template>

        {{-- Modal: registrar ya la próxima toma, que es de otro día --}}
        <template x-if="modal === 'adelantada' && toma">
            <div>
                <div class="velo" @click="cerrar()"></div>
                <div class="modal pointer-events-none">
                    <div class="card pointer-events-auto w-full max-w-sm p-5 shadow-flotante" role="alertdialog" aria-modal="true" aria-labelledby="titulo-adelantada" aria-describedby="texto-adelantada">
                        <h2 id="titulo-adelantada" class="flex items-center gap-2 text-xl font-bold">
                            <x-lucide-calendar-clock class="size-6 shrink-0 text-[#A15C00]" aria-hidden="true" />{{ __('¿Estás seguro?') }}
                        </h2>
                        <p id="texto-adelantada" class="mt-2 text-lg" x-text="@js(__('Tu toma de :medicamento es :cuando. ¿Quieres registrarla ahora como tomada?')).replace(':medicamento', toma.nombre).replace(':cuando', toma.cuando)"></p>
                        <div class="mt-5 grid gap-3">
                            <form method="POST" :action="toma.tomada">
                                @csrf
                                <input type="hidden" name="adelantada" value="1">
                                <button type="submit" class="btn-primario min-h-14 w-full text-lg">{{ __('Sí, registrar') }}</button>
                            </form>
                            <button type="button" class="btn-secundario min-h-14" @click="cerrar()" x-init="$el.focus()">{{ __('Cancelar') }}</button>
                        </div>
                    </div>
                </div>
            </div>
        </template>

        {{-- Modal: posible duplicado --}}
        <template x-if="modal === 'duplicado' && toma">
            <div>
                <div class="velo" @click="cerrar()"></div>
                <div class="modal pointer-events-none">
                    <div class="card pointer-events-auto w-full max-w-sm p-5 shadow-flotante" role="alertdialog" aria-modal="true" aria-labelledby="titulo-dup" aria-describedby="texto-dup">
                        <h2 id="titulo-dup" class="text-xl font-bold">{{ __('Ya está registrada') }}</h2>
                        <p id="texto-dup" class="mt-2 text-lg" x-text="aviso"></p>
                        <div class="mt-5 grid gap-3">
                            <form method="POST" :action="toma.tomada">
                                @csrf
                                <input type="hidden" name="confirmar" value="1">
                                <button type="submit" class="btn-primario min-h-14 w-full">{{ __('Sí, registrar otra') }}</button>
                            </form>
                            <button type="button" class="btn-secundario min-h-14" @click="cerrar()" x-init="$el.focus()">{{ __('Cancelar') }}</button>
                        </div>
                    </div>
                </div>
            </div>
        </template>
    </div>
</x-layouts.paciente>

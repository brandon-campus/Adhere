<x-layouts.paciente :titulo="__('Registrar las tomas de hoy')">
    @php
        $otra = \App\Http\Requests\Paciente\BarrerasRequest::OTRA;
        $secundarias = $opciones->get(\App\Enums\MenuBarrera::Otro->value, collect())->map(fn ($barrera) => (string) $barrera->id)->push($otra)->values();
        $textos = $opciones->collapse()->mapWithKeys(fn ($barrera) => [$barrera->id => $barrera->texto])->put($otra, __('Otra cosa distinta'));
        // Marcadas por defecto, salvo las que todavía no tocan: nadie confirma una toma que aún no ha hecho.
        $tomas = $grupos->collapse()
            ->filter(fn ($toma) => $toma->sinRespuesta())
            ->mapWithKeys(fn ($toma) => [$toma->id => [
                'nombre' => $toma->tratamiento->nombreConDosis(),
                'hora' => $toma->programada_para->format('H:i'),
                'futura' => $toma->programada_para->isFuture(),
                'estado' => old("tomas.{$toma->id}.estado", $toma->programada_para->isFuture() ? 'pendiente' : 'tomada'),
                'motivo' => (string) old("tomas.{$toma->id}.motivo", ''),
            ]]);
    @endphp

    <div class="flex flex-1 flex-col" x-data="{
            tomas: @js($tomas),
            textos: @js($textos),
            secundarias: @js($secundarias),
            {{-- Toma a la que se le está eligiendo el motivo; null = se ve el listado. --}}
            editando: null,
            motivo: '',
            otras: false,
            enfocar() { this.$nextTick(() => { window.scrollTo(0, 0); this.$refs.titulo.focus() }) },
            alternar(id) {
                const toma = this.tomas[id];
                if (toma.estado !== 'tomada') { toma.estado = 'tomada'; toma.motivo = ''; return; }
                if (toma.futura) { toma.estado = 'pendiente'; return; }
                this.pedirMotivo(id);
            },
            pedirMotivo(id) {
                this.motivo = this.tomas[id].motivo;
                this.otras = this.secundarias.includes(this.motivo);
                this.editando = id;
                this.enfocar();
            },
            cambiar(valor) { this.motivo = ''; this.otras = valor; this.enfocar() },
            volver() {
                const id = this.editando;
                this.editando = null;
                this.$nextTick(() => document.getElementById('toma-' + id)?.focus());
            },
            guardarMotivo() {
                Object.assign(this.tomas[this.editando], { estado: 'no_tomada', motivo: this.motivo });
                this.volver();
            },
        }">

        {{-- Listado del día --}}
        <div x-show="editando === null" class="flex flex-1 flex-col">
            <a href="{{ route('paciente.inicio') }}" class="btn-texto -ml-2 self-start"><x-lucide-arrow-left class="size-5" aria-hidden="true" />{{ __('Atrás') }}</a>
            <h1 class="mt-2 text-2xl font-bold">{{ __('Registrar las tomas de hoy') }}</h1>
            <p class="mt-1">{{ __('Desmarca las que no hayas tomado.') }}</p>
            <p class="mt-3 flex items-start gap-2 rounded-card bg-navy-50 p-3 text-navy">
                <x-lucide-clock class="mt-0.5 size-5 shrink-0" aria-hidden="true" />{{ __('Horas orientativas: si la tomaste a otra hora distinta, cuenta como tomada.') }}
            </p>

            @if ($errors->any())
                <p class="campo-error mt-3" role="alert">{{ $errors->first() }}</p>
            @endif

            <form method="POST" action="{{ route('paciente.registro-diario.store') }}" class="flex flex-1 flex-col">
                @csrf

                @foreach (\App\Support\Momentos::MOMENTOS as $momento)
                    @continue(! $grupos->has($momento))
                    <section class="mt-5" aria-labelledby="momento-{{ $momento }}">
                        <h2 id="momento-{{ $momento }}" class="text-lg font-bold">{{ \App\Support\Momentos::etiqueta($momento) }}</h2>
                        <ul class="mt-2 space-y-2">
                            @foreach ($grupos->get($momento) as $toma)
                                @php $hora = $toma->programada_para->format('H:i'); @endphp
                                @if ($toma->sinRespuesta())
                                    <li>
                                        <input type="hidden" name="tomas[{{ $toma->id }}][estado]" :value="tomas[{{ $toma->id }}].estado">
                                        <input type="hidden" name="tomas[{{ $toma->id }}][motivo]" :value="tomas[{{ $toma->id }}].motivo">
                                        <button type="button" id="toma-{{ $toma->id }}" role="checkbox" class="opcion min-h-16"
                                                :aria-checked="(tomas[{{ $toma->id }}].estado === 'tomada').toString()" @click="alternar({{ $toma->id }})">
                                            <span class="flex-1">
                                                <span class="block">{{ $toma->tratamiento->nombreConDosis() }}</span>
                                                <span class="block font-normal text-muted">{{ $toma->dosis() }} · <span class="tnum">{{ $hora }}</span></span>
                                                <span class="block text-sm font-normal text-muted" x-show="tomas[{{ $toma->id }}].estado === 'pendiente'">{{ __('Todavía no toca. Márcala solo si ya la has tomado.') }}</span>
                                            </span>
                                            <span class="flex size-7 shrink-0 items-center justify-center rounded-md border-2 text-white"
                                                  :class="tomas[{{ $toma->id }}].estado === 'tomada' ? 'border-navy bg-navy' : 'border-[#B8C2D0]'" aria-hidden="true">
                                                <x-lucide-check class="size-4 stroke-3" />
                                            </span>
                                        </button>
                                        <div class="flex items-center justify-between gap-3 px-4 pt-1" x-show="tomas[{{ $toma->id }}].estado === 'no_tomada'" x-cloak>
                                            <p class="text-sm"><span class="font-semibold">{{ __('No tomada') }}:</span> <span x-text="textos[tomas[{{ $toma->id }}].motivo]"></span></p>
                                            <button type="button" class="btn-texto shrink-0 text-sm" @click="pedirMotivo({{ $toma->id }})">{{ __('Cambiar motivo') }}</button>
                                        </div>
                                    </li>
                                @else
                                    {{-- Ya registrada antes: solo se muestra. --}}
                                    <li class="flex min-h-14 items-center justify-between gap-3 rounded-xl border border-borde px-4 py-2 text-muted">
                                        <span>
                                            <span class="block font-semibold">{{ $toma->tratamiento->nombreConDosis() }}</span>
                                            <span class="tnum block">{{ $hora }}</span>
                                        </span>
                                        <span class="text-sm">{{ $toma->estado === \App\Enums\EstadoToma::Tomada ? __('Tomada :hora', ['hora' => $toma->registrada_en->format('H:i')]) : __('No tomada') }}</span>
                                    </li>
                                @endif
                            @endforeach
                        </ul>
                    </section>
                @endforeach

                <div class="sticky bottom-0 -mx-6 mt-auto border-t border-borde bg-fondo/95 px-6 pt-3 pb-[max(1rem,env(safe-area-inset-bottom))] backdrop-blur md:static md:mx-0 md:border-0 md:bg-transparent md:px-0 md:pt-8 md:pb-0 md:backdrop-blur-none">
                    <button type="submit" class="btn-primario w-full" :disabled="Object.values(tomas).every((toma) => toma.estado === 'pendiente')">{{ __('Finalizar el registro') }}</button>
                </div>
            </form>
        </div>

        {{-- Motivo de la toma desmarcada. "Atrás" la deja como estaba. --}}
        <div x-show="editando !== null" x-cloak class="flex flex-1 flex-col">
            <button type="button" class="btn-texto -ml-2 self-start" @click="otras ? cambiar(false) : volver()"><x-lucide-arrow-left class="size-5" aria-hidden="true" />{{ __('Atrás') }}</button>
            <h1 x-ref="titulo" tabindex="-1" class="mt-2 text-2xl font-bold outline-none">{{ __('¿Por qué no la has tomado?') }}</h1>
            <p class="mt-1 text-muted"><strong class="text-navy" x-text="tomas[editando]?.nombre"></strong> · <span class="tnum" x-text="tomas[editando]?.hora"></span></p>

            {{-- Al tocar un motivo se guarda y se vuelve al listado. Con teclado (detail 0) se elige y se pulsa «Guardar»,
                 para que moverse con las flechas no salga de la lista. --}}
            <div @click="const opcion = $event.target.closest('label'); if (opcion && $event.detail) { motivo = opcion.querySelector('input').value; guardarMotivo() }">
                <x-paciente.motivos :opciones="$opciones" />
            </div>

            <div class="sticky bottom-0 -mx-6 mt-auto border-t border-borde bg-fondo/95 px-6 pt-3 pb-[max(1rem,env(safe-area-inset-bottom))] backdrop-blur md:static md:mx-0 md:border-0 md:bg-transparent md:px-0 md:pt-8 md:pb-0 md:backdrop-blur-none">
                <button type="button" class="btn-primario w-full" :disabled="!motivo" @click="guardarMotivo()">{{ __('Guardar') }}</button>
            </div>
        </div>
    </div>
</x-layouts.paciente>

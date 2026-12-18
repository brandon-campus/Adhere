@props(['legend', 'ayuda' => null, 'requerido' => false, 'libre' => true, 'porMomentos' => false, 'unico' => false])

{{-- Editor de medicamentos (registro del paciente y tratamiento indicado por el profesional).
     Debe estar dentro de un x-data que incluya editorTratamientos().
     - porMomentos (profesional): pauta Mañana · Tarde · Noche con unidades; sin horas.
     - Registro del paciente: lo indicado por el profesional muestra la pauta y solo pide la hora de cada momento
       (no se puede quitar ni cambiar; el servidor también lo impide); lo que añade el paciente lleva cantidad y horas libres.
     - unico (ficha del paciente): un solo medicamento, sin "Quitar" ni "Añadir medicamento". --}}
@php
    $unidades = [
        'comprimido' => __('comprimidos'), 'capsula' => __('cápsulas'), 'ml' => 'ml', 'gota' => __('gotas'), 'sobre' => __('sobres'),
    ];
    $dias = [
        1 => [__('L'), __('Lunes')], 2 => [__('M'), __('Martes')], 3 => [__('X'), __('Miércoles')], 4 => [__('J'), __('Jueves')],
        5 => [__('V'), __('Viernes')], 6 => [__('S'), __('Sábado')], 7 => [__('D'), __('Domingo')],
    ];
@endphp

<fieldset>
    <legend class="campo-label">{{ $legend }} @if ($requerido)<span class="text-critico" aria-hidden="true">*</span>@endif</legend>
    @if ($ayuda)<span class="campo-ayuda">{{ $ayuda }}</span>@endif

    <div class="space-y-4">
        <template x-for="(t, i) in tratamientos" :key="t.uid">
            <div class="card p-4">
                <div class="flex items-center justify-between">
                    <span class="text-sm font-bold tracking-wide text-muted uppercase">{{ __('Medicamento') }} <span x-text="i + 1"></span></span>
                    <button type="button" x-show="{{ $unico ? 'false' : '!t.indicado && tratamientos.length > '.($requerido ? 1 : 0) }}" class="btn-texto min-h-10 text-critico" @click="tratamientos.splice(i, 1)">
                        <template x-if="t.tratamiento_id"><span class="inline-flex items-center gap-1"><x-lucide-pause class="size-4" aria-hidden="true" />{{ __('Suspender') }}</span></template>
                        <template x-if="!t.tratamiento_id"><span class="inline-flex items-center gap-1"><x-lucide-trash-2 class="size-4" aria-hidden="true" />{{ __('Quitar') }}</span></template>
                    </button>
                </div>

                {{-- Datos enviados --}}
                <template x-if="t.tratamiento_id"><input type="hidden" :name="`tratamientos[${i}][tratamiento_id]`" :value="t.tratamiento_id"></template>
                <input type="hidden" :name="t.tratamiento_id ? null : `tratamientos[${i}][farmaco_id]`" :value="t.farmaco_id ?? ''">
                <template x-for="d in t.dias" :key="d"><input type="hidden" :name="`tratamientos[${i}][dias][]`" :value="d"></template>

                {{-- Buscador en la biblioteca --}}
                <div class="mt-3" x-show="!t.farmaco_id && !t.pendiente">
                    <label :for="`buscar-${t.uid}`" class="sr-only">{{ __('Buscar medicamento') }}</label>
                    <div class="relative">
                        <span class="pointer-events-none absolute inset-y-0 left-4 flex items-center text-muted"><x-lucide-search class="size-5" aria-hidden="true" /></span>
                        <input :id="`buscar-${t.uid}`" class="campo pl-11" placeholder="{{ __('Buscar por nombre') }}" x-model="t.q" autocomplete="off">
                    </div>
                    <ul class="mt-2 divide-y divide-borde overflow-hidden rounded-lg border border-borde bg-white">
                        <template x-for="f in buscar(t.q)" :key="f.id">
                            <li><button type="button" class="flex min-h-12 w-full items-center justify-between px-4 text-left hover:bg-fondo" @click="elegir(t, f)">
                                {{-- El profesional indica la dosis más abajo: aquí solo el nombre. --}}
                                <span><span class="font-semibold text-navy" x-text="f.nombre"></span> @unless ($porMomentos)<span class="text-muted" x-text="f.concentracion"></span>@endunless</span>
                                <x-lucide-plus class="size-5 text-muted" aria-hidden="true" />
                            </button></li>
                        </template>
                        <li x-show="!buscar(t.q).length" class="px-4 py-3 text-muted">{{ __('No hay resultados.') }}</li>
                    </ul>
                    @if ($libre)
                        <button type="button" class="btn-texto mt-1 text-sm" @click="t.pendiente = true; t.nombre_libre = t.q">{{ __('No encuentro mi medicamento') }}</button>
                    @endif
                </div>

                {{-- Medicamento elegido --}}
                <div class="mt-3 flex items-center justify-between gap-3 rounded-lg bg-navy-50 px-4 py-3" x-show="t.farmaco_id">
                    {{-- Un medicamento en curso puede no estar en la biblioteca (p. ej. pendiente de revisión): se muestra su nombre. --}}
                    <span><span class="font-bold text-navy" x-text="farmaco(t.farmaco_id)?.nombre || t.nombre"></span> <span class="text-muted" x-text="{{ $porMomentos ? 't.concentracion' : 't.concentracion || farmaco(t.farmaco_id)?.concentracion' }}"></span></span>
                    <button type="button" class="btn-texto min-h-10 text-sm" x-show="!t.indicado && !t.tratamiento_id" @click="t.farmaco_id = null">{{ __('Cambiar') }}</button>
                </div>

                {{-- "No encuentro mi medicamento" --}}
                <div class="mt-3" x-show="t.pendiente && !t.farmaco_id">
                    <label :for="`libre-${t.uid}`" class="campo-label">{{ __('Nombre del medicamento') }}</label>
                    <input :id="`libre-${t.uid}`" :name="t.pendiente ? `tratamientos[${i}][nombre_libre]` : null" class="campo" x-model="t.nombre_libre" placeholder="{{ __('Como aparece en la caja') }}" maxlength="120">
                    <p class="mt-2 flex gap-2 text-sm text-muted"><x-lucide-info class="mt-0.5 size-4 shrink-0" aria-hidden="true" />{{ __('Tu profesional sanitario lo revisará y añadirá su información.') }}</p>
                    <button type="button" class="btn-texto text-sm" @click="t.pendiente = false; t.nombre_libre = ''">{{ __('Volver a buscar') }}</button>
                </div>

                <div x-show="t.farmaco_id || t.pendiente" class="mt-4 space-y-4">
                    @if ($porMomentos)
                        {{-- Profesional: dosis del fármaco, forma y marca --}}
                        <div class="grid gap-3 sm:grid-cols-3">
                            <div>
                                <label :for="`dosis-${t.uid}`" class="campo-label text-sm">{{ __('Dosis') }} <span class="text-critico" aria-hidden="true">*</span></label>
                                <input :id="`dosis-${t.uid}`" :name="`tratamientos[${i}][concentracion]`" class="campo" x-model="t.concentracion" placeholder="{{ __('Ej.: 20 mg') }}" maxlength="60" autocomplete="off" required>
                            </div>
                            <div>
                                <label :for="`forma-${t.uid}`" class="campo-label text-sm">{{ __('Forma farmacéutica') }}</label>
                                <select :id="`forma-${t.uid}`" :name="`tratamientos[${i}][forma_farmaceutica]`" class="campo" x-model="t.forma_farmaceutica">
                                    <option value="">{{ __('Sin indicar') }}</option>
                                    @foreach (\App\Enums\FormaFarmaceutica::cases() as $forma)
                                        <option value="{{ $forma->value }}">{{ $forma->etiqueta() }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label :for="`marca-${t.uid}`" class="campo-label text-sm">{{ __('Nombre comercial') }}</label>
                                <input :id="`marca-${t.uid}`" :name="`tratamientos[${i}][nombre_comercial]`" class="campo" x-model="t.nombre_comercial" placeholder="{{ __('Opcional') }}" maxlength="120" autocomplete="off">
                            </div>
                        </div>
                        {{-- Profesional: unidades por momento del día --}}
                        <div>
                            <label :for="`uni-${t.uid}`" class="campo-label text-sm">{{ __('Unidad') }}</label>
                            <select :id="`uni-${t.uid}`" :name="`tratamientos[${i}][unidad]`" class="campo" x-model="t.unidad">
                                @foreach ($unidades as $valor => $texto)
                                    <option value="{{ $valor }}">{{ $texto }}</option>
                                @endforeach
                            </select>
                        </div>
                        <fieldset>
                            <legend class="campo-label text-sm">{{ __('Pauta') }} <span class="font-normal text-muted tnum" x-show="!t.a_demanda" x-text="'(' + pautaCorta(t.momentos) + ')'"></span></legend>
                            <span class="campo-ayuda" x-show="!t.a_demanda">{{ __('Unidades en cada momento del día (0, 0,5, 1, 2…). La hora la elige el paciente.') }}</span>
                            {{-- A demanda (sin pauta fija, p. ej. inhaladores): se ocultan los momentos y no se programan tomas --}}
                            <input type="hidden" :name="t.a_demanda ? `tratamientos[${i}][a_demanda]` : null" value="1">
                            <div class="grid grid-cols-[1fr_auto] items-end gap-3">
                                <div class="grid grid-cols-3 gap-3" x-show="!t.a_demanda">
                                    @foreach (\App\Support\Momentos::MOMENTOS as $momento)
                                        <div>
                                            <label :for="`mom-{{ $momento }}-${t.uid}`" class="block text-sm font-semibold text-navy">{{ \App\Support\Momentos::etiqueta($momento) }}</label>
                                            {{-- Se escribe de corrido ("1-0-0"): ver tecladoPauta en app.js. El valor se envía con punto decimal. --}}
                                            <input :id="`mom-{{ $momento }}-${t.uid}`" type="text" inputmode="decimal" autocomplete="off" maxlength="4"
                                                   pattern="(0|[1-9][0-9]?)([.,][05])?" title="{{ __('Las unidades van de media en media (0, 0,5, 1, 1,5…).') }}"
                                                   class="campo tnum" x-model="t.momentos.{{ $momento }}" :disabled="t.a_demanda"
                                                   @keydown="teclaPauta($event, t, '{{ $momento }}')" @focus="entrarPauta($event)" @mouseup="soltarPauta($event)">
                                            <input type="hidden" :name="`tratamientos[${i}][momentos][{{ $momento }}]`" :value="t.a_demanda ? 0 : unidadesEnvio(t.momentos.{{ $momento }})">
                                        </div>
                                    @endforeach
                                </div>
                                <label class="col-start-2 flex min-h-12 cursor-pointer items-center gap-2 font-semibold text-navy">
                                    <input type="checkbox" class="size-5 shrink-0 accent-navy" x-model="t.a_demanda">
                                    {{ __('A demanda') }}
                                </label>
                            </div>
                        </fieldset>
                    @else
                    {{-- Registro: indicado a demanda por el profesional; sin horas ni alarmas --}}
                    <template x-if="t.indicado && t.a_demanda">
                        <div>
                            <input type="hidden" :name="`tratamientos[${i}][unidad]`" :value="t.unidad">
                            <input type="hidden" :name="`tratamientos[${i}][a_demanda]`" value="1">
                            <div class="rounded-lg border border-borde bg-white px-4 py-3">
                                <p class="text-lg font-bold text-navy">{{ __('A demanda') }}</p>
                                <p class="text-sm text-muted">{{ __('Sin horario fijo: registra cada toma desde «Registrar toma» cuando la uses.') }}</p>
                            </div>
                        </div>
                    </template>

                    {{-- Registro: pauta indicada por el profesional; el paciente elige la hora de cada momento --}}
                    <template x-if="t.indicado && !t.a_demanda">
                        <div class="space-y-3">
                            <input type="hidden" :name="`tratamientos[${i}][unidad]`" :value="t.unidad">
                            <template x-for="m in momentosDelDia" :key="m"><input type="hidden" :name="`tratamientos[${i}][momentos][${m}]`" :value="t.momentos[m]"></template>
                            <div class="rounded-lg border border-borde bg-white px-4 py-3">
                                <p class="text-lg font-bold text-navy tnum" x-text="pautaCorta(t.momentos)"></p>
                                <p class="text-sm text-muted">{{ __('Mañana - tarde - noche') }}</p>
                                <p class="mt-1 text-sm text-muted" x-show="t.dias.length < 7">{{ __('Días') }}: <span x-text="t.dias.map((d) => @js(collect($dias)->map(fn ($d) => $d[0]))[d]).join(' ')"></span></p>
                                <p class="mt-1 text-sm text-muted" x-show="t.duracion_unidad !== 'indefinido'">{{ __('Duración') }}: <span x-text="t.duracion_valor + ' ' + (@js(['dias' => __('días'), 'semanas' => __('semanas'), 'meses' => __('meses')])[t.duracion_unidad] ?? '')"></span></p>
                            </div>
                            <fieldset>
                                <legend class="campo-label text-sm">{{ __('¿A qué hora la tomas?') }}</legend>
                                <span class="campo-ayuda">{{ __('Referencia orientativa para el aviso; no tiene que ser exacta.') }}</span>
                                <div class="space-y-2">
                                    @foreach (\App\Support\Momentos::MOMENTOS as $momento)
                                        <div class="grid grid-cols-[1fr_8rem] items-center gap-3" x-show="Number(t.momentos.{{ $momento }}) > 0">
                                            <label :for="`hm-{{ $momento }}-${t.uid}`" class="font-semibold text-navy">
                                                {{ \App\Support\Momentos::etiqueta($momento) }}
                                                <span class="block text-sm font-normal text-muted" x-text="String(t.momentos.{{ $momento }}).replace('.', ',') + ' ' + (@js($unidades)[t.unidad] ?? t.unidad)"></span>
                                            </label>
                                            <input type="time" :id="`hm-{{ $momento }}-${t.uid}`" class="campo tnum"
                                                   :name="Number(t.momentos.{{ $momento }}) > 0 ? `tratamientos[${i}][horas_momentos][{{ $momento }}]` : null"
                                                   x-model="t.horas_momentos.{{ $momento }}">
                                        </div>
                                    @endforeach
                                </div>
                            </fieldset>
                        </div>
                    </template>

                    {{-- Medicamento que configura el propio paciente: cantidad y horas libres --}}
                    <template x-if="!t.indicado">
                    <div class="space-y-4">
                    <div class="grid grid-cols-[6rem_1fr] gap-3">
                        <div>
                            <label :for="`cant-${t.uid}`" class="campo-label text-sm">{{ __('Cantidad') }}</label>
                            <input :id="`cant-${t.uid}`" :name="`tratamientos[${i}][cantidad]`" type="number" min="0.5" step="0.5" inputmode="decimal" class="campo tnum" x-model="t.cantidad">
                        </div>
                        <div>
                            <label :for="`uni-${t.uid}`" class="campo-label text-sm">{{ __('Por toma') }}</label>
                            <select :id="`uni-${t.uid}`" :name="`tratamientos[${i}][unidad]`" class="campo" x-model="t.unidad">
                                @foreach ($unidades as $valor => $texto)
                                    <option value="{{ $valor }}">{{ $texto }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div>
                        <span class="campo-label text-sm">{{ __('Horas') }}</span>
                        <span class="campo-ayuda">{{ __('Referencia orientativa para el aviso; no tiene que ser exacta.') }}</span>
                        <div class="space-y-2">
                            <template x-for="(h, hi) in t.horas" :key="hi">
                                <div class="flex gap-2">
                                    <input type="time" :name="`tratamientos[${i}][horas][]`" class="campo tnum" x-model="t.horas[hi]" :aria-label="`{{ __('Hora') }} ${hi + 1}`">
                                    <button type="button" x-show="t.horas.length > 1" class="btn-secundario size-12 shrink-0 px-0" @click="t.horas.splice(hi, 1)" aria-label="{{ __('Quitar hora') }}"><x-lucide-x class="size-5" aria-hidden="true" /></button>
                                </div>
                            </template>
                        </div>
                        <button type="button" class="btn-texto text-sm" @click="t.horas.push('20:00')"><x-lucide-plus class="size-4" aria-hidden="true" />{{ __('Añadir hora') }}</button>
                    </div>
                    </div>
                    </template>
                    @endif

                    {{-- Lo indicado por el profesional no cambia de días ni de duración --}}
                    <div x-show="!t.indicado">
                        <span class="campo-label text-sm" :id="`dias-${t.uid}`">{{ __('Días') }}</span>
                        <div class="flex justify-between gap-1" role="group" :aria-labelledby="`dias-${t.uid}`">
                            @foreach ($dias as $n => [$corto, $largo])
                                <button type="button" class="flex aspect-square max-w-12 flex-1 items-center justify-center rounded-full border-2 font-bold"
                                        :class="t.dias.includes({{ $n }}) ? 'border-navy bg-navy text-white' : 'border-borde bg-white text-muted'"
                                        :aria-pressed="t.dias.includes({{ $n }})" aria-label="{{ $largo }}" @click="alternarDia(t, {{ $n }})">{{ $corto }}</button>
                            @endforeach
                        </div>
                    </div>

                    <div x-show="!t.indicado">
                        <span class="campo-label text-sm">{{ __('Duración') }}</span>
                        <div class="grid grid-cols-[6rem_1fr] gap-3">
                            <input type="number" min="1" inputmode="numeric" class="campo tnum" :name="`tratamientos[${i}][duracion_valor]`" x-model="t.duracion_valor"
                                   :disabled="t.duracion_unidad === 'indefinido'" aria-label="{{ __('Cantidad de duración') }}">
                            <select class="campo" :name="`tratamientos[${i}][duracion_unidad]`" x-model="t.duracion_unidad" aria-label="{{ __('Unidad de duración') }}">
                                <option value="indefinido">{{ __('Sin fecha de fin') }}</option>
                                <option value="dias">{{ __('Días') }}</option>
                                <option value="semanas">{{ __('Semanas') }}</option>
                                <option value="meses">{{ __('Meses') }}</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>
        </template>
    </div>

    @unless ($unico)
        <button type="button" class="mt-3 flex min-h-12 w-full items-center justify-center gap-2 rounded-xl border-2 border-dashed border-[#B8C2D0] font-semibold text-navy hover:bg-white" @click="tratamientos.push(nuevo())">
            <x-lucide-plus class="size-5" aria-hidden="true" />{{ __('Añadir medicamento') }}
        </button>
    @endunless

    @if ($errors->any())
        <ul class="mt-3 space-y-1" role="alert">
            @foreach (collect($errors->messages())->flatten()->unique() as $mensaje)
                <li class="campo-error">{{ $mensaje }}</li>
            @endforeach
        </ul>
    @endif
</fieldset>

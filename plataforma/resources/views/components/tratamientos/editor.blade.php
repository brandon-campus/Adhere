@props(['legend', 'ayuda' => null, 'requerido' => false, 'libre' => true])

{{-- Editor de medicamentos (registro del paciente y tratamiento indicado por el profesional).
     Debe estar dentro de un x-data que incluya editorTratamientos(). --}}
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
                    <button type="button" x-show="tratamientos.length > {{ $requerido ? 1 : 0 }}" class="btn-texto min-h-10 text-critico" @click="tratamientos.splice(i, 1)">
                        <x-lucide-trash-2 class="size-4" aria-hidden="true" />{{ __('Quitar') }}
                    </button>
                </div>

                {{-- Datos enviados --}}
                <input type="hidden" :name="`tratamientos[${i}][farmaco_id]`" :value="t.farmaco_id ?? ''">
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
                                <span><span class="font-semibold text-navy" x-text="f.nombre"></span> <span class="text-muted" x-text="f.concentracion"></span></span>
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
                    <span><span class="font-bold text-navy" x-text="farmaco(t.farmaco_id)?.nombre"></span> <span class="text-muted" x-text="farmaco(t.farmaco_id)?.concentracion"></span></span>
                    <button type="button" class="btn-texto min-h-10 text-sm" @click="t.farmaco_id = null">{{ __('Cambiar') }}</button>
                </div>

                {{-- "No encuentro mi medicamento" --}}
                <div class="mt-3" x-show="t.pendiente && !t.farmaco_id">
                    <label :for="`libre-${t.uid}`" class="campo-label">{{ __('Nombre del medicamento') }}</label>
                    <input :id="`libre-${t.uid}`" :name="t.pendiente ? `tratamientos[${i}][nombre_libre]` : null" class="campo" x-model="t.nombre_libre" placeholder="{{ __('Como aparece en la caja') }}" maxlength="120">
                    <p class="mt-2 flex gap-2 text-sm text-muted"><x-lucide-info class="mt-0.5 size-4 shrink-0" aria-hidden="true" />{{ __('Tu profesional sanitario lo revisará y añadirá su información.') }}</p>
                    <button type="button" class="btn-texto text-sm" @click="t.pendiente = false; t.nombre_libre = ''">{{ __('Volver a buscar') }}</button>
                </div>

                <div x-show="t.farmaco_id || t.pendiente" class="mt-4 space-y-4">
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

                    <div>
                        <span class="campo-label text-sm" :id="`dias-${t.uid}`">{{ __('Días') }}</span>
                        <div class="flex justify-between gap-1" role="group" :aria-labelledby="`dias-${t.uid}`">
                            @foreach ($dias as $n => [$corto, $largo])
                                <button type="button" class="flex aspect-square max-w-12 flex-1 items-center justify-center rounded-full border-2 font-bold"
                                        :class="t.dias.includes({{ $n }}) ? 'border-navy bg-navy text-white' : 'border-borde bg-white text-muted'"
                                        :aria-pressed="t.dias.includes({{ $n }})" aria-label="{{ $largo }}" @click="alternarDia(t, {{ $n }})">{{ $corto }}</button>
                            @endforeach
                        </div>
                    </div>

                    <div>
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

    <button type="button" class="mt-3 flex min-h-12 w-full items-center justify-center gap-2 rounded-xl border-2 border-dashed border-[#B8C2D0] font-semibold text-navy hover:bg-white" @click="tratamientos.push(nuevo())">
        <x-lucide-plus class="size-5" aria-hidden="true" />{{ __('Añadir medicamento') }}
    </button>

    @if ($errors->any())
        <ul class="mt-3 space-y-1" role="alert">
            @foreach (collect($errors->messages())->flatten()->unique() as $mensaje)
                <li class="campo-error">{{ $mensaje }}</li>
            @endforeach
        </ul>
    @endif
</fieldset>

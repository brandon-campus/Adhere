@props(['enfermedades' => null, 'vacio' => __('Sin medicamentos en curso.')])

{{-- Tratamiento en tarjetas: enfermedades y, por medicamento, dosis, pauta por momentos, días y duración.
     Dentro de un x-data con editorTratamientos() (usa tratamientos, nombreConDosis, pautaCorta y unidadesDe).
     - enfermedades (id => nombre): muestra las elegidas (x-data "enfermedades"). --}}
@php
    $unidades = [
        'comprimido' => [__('comprimido'), __('comprimidos')], 'capsula' => [__('cápsula'), __('cápsulas')], 'ml' => ['ml', 'ml'],
        'gota' => [__('gota'), __('gotas')], 'sobre' => [__('sobre'), __('sobres')],
    ];
    $dias = [1 => __('Lunes'), 2 => __('Martes'), 3 => __('Miércoles'), 4 => __('Jueves'), 5 => __('Viernes'), 6 => __('Sábado'), 7 => __('Domingo')];
    $duraciones = ['dias' => [__('día'), __('días')], 'semanas' => [__('semana'), __('semanas')], 'meses' => [__('mes'), __('meses')]];
    $formas = collect(\App\Enums\FormaFarmaceutica::cases())->mapWithKeys(fn ($forma) => [$forma->value => $forma->etiqueta()]);
    $iconos = ['manana' => 'lucide-sunrise', 'tarde' => 'lucide-sun', 'noche' => 'lucide-moon'];
@endphp

@if ($enfermedades)
    <div x-show="enfermedades.length">
        <h3 class="font-sans text-sm font-bold text-muted">{{ __('Enfermedades') }}</h3>
        <ul class="mt-2 flex flex-wrap gap-2">
            <template x-for="id in enfermedades" :key="id">
                <li class="rounded-full bg-navy-50 px-3 py-1 font-semibold text-navy" x-text="@js($enfermedades)[id] ?? ''"></li>
            </template>
        </ul>
    </div>
@endif

<div>
    <h3 class="font-sans text-sm font-bold text-muted">{{ __('Medicamentos') }} <span x-text="`(${tratamientos.length})`"></span></h3>
    <p x-show="!tratamientos.length" class="mt-2 text-muted">{{ $vacio }}</p>
    <ul class="mt-2 space-y-4" x-show="tratamientos.length">
        <template x-for="t in tratamientos" :key="t.uid">
            <li class="overflow-hidden rounded-2xl border border-borde">
                <div class="flex items-start justify-between gap-4 bg-fondo px-5 py-4">
                    <div>
                        <p class="text-xl font-bold text-navy" x-text="nombreConDosis(t)"></p>
                        <p class="text-muted" x-text="[@js($formas)[t.forma_farmaceutica], t.nombre_comercial.trim()].filter(Boolean).join(' · ')"></p>
                    </div>
                    <p class="shrink-0 text-xl font-bold text-navy tnum" x-text="t.a_demanda ? @js(__('A demanda')) : pautaCorta(t.momentos)"></p>
                </div>

                <dl class="grid grid-cols-3 divide-x divide-borde border-t border-borde text-center" x-show="!t.a_demanda">
                    @foreach (\App\Support\Momentos::MOMENTOS as $momento)
                        <div class="px-3 py-4" x-data="{ get cantidad() { return unidadesDe(t, '{{ $momento }}') } }">
                            <dt class="flex items-center justify-center gap-1.5 text-sm font-semibold text-muted">
                                <x-dynamic-component :component="$iconos[$momento]" class="size-4" aria-hidden="true" />{{ \App\Support\Momentos::etiqueta($momento) }}
                            </dt>
                            <dd class="mt-1" :class="cantidad ? 'font-bold text-navy' : 'text-muted'"
                                x-text="cantidad ? `${String(cantidad).replace('.', ',')} ${@js($unidades)[t.unidad]?.[cantidad > 1 ? 1 : 0] ?? t.unidad}` : @js(__('No toma'))"></dd>
                        </div>
                    @endforeach
                </dl>

                <dl class="grid gap-3 border-t border-borde px-5 py-4 sm:grid-cols-2">
                    <div>
                        <dt class="text-sm font-semibold text-muted">{{ __('Días') }}</dt>
                        <dd class="text-texto" x-text="t.dias.length === 7 ? @js(__('Todos los días')) : t.dias.map((d) => @js($dias)[d]).join(', ')"></dd>
                    </div>
                    <div>
                        <dt class="text-sm font-semibold text-muted">{{ __('Duración') }}</dt>
                        <dd class="text-texto" x-text="t.duracion_unidad === 'indefinido' ? @js(__('Sin fecha de fin')) : `${t.duracion_valor} ${@js($duraciones)[t.duracion_unidad]?.[Number(t.duracion_valor) === 1 ? 0 : 1] ?? ''}`"></dd>
                    </div>
                </dl>
            </li>
        </template>
    </ul>
</div>

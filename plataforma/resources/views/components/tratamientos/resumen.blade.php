{{-- Vista resumida antes de guardar el tratamiento ("Enalapril 20 mg 1-0-0"). Dentro de un x-data="tratamientoIndicado(…)". --}}
<section x-show="revisando" x-cloak aria-labelledby="t-resumen" class="space-y-6">
    <div>
        <h2 id="t-resumen" x-ref="resumen" tabindex="-1" class="font-sans text-xl font-bold text-texto outline-none">{{ __('Revisa el tratamiento antes de confirmar') }}</h2>
        <ul class="mt-4 divide-y divide-borde rounded-2xl border border-borde">
            <template x-for="t in tratamientos" :key="t.uid">
                <li class="flex items-baseline justify-between gap-4 px-5 py-4">
                    <span>
                        <span class="text-lg font-bold text-navy" x-text="nombreConDosis(t)"></span>
                        <span class="block text-sm text-muted" x-show="t.nombre_comercial.trim()" x-text="t.nombre_comercial"></span>
                    </span>
                    <span class="shrink-0 text-lg font-bold tnum" x-text="t.a_demanda ? @js(__('A demanda')) : pautaCorta(t.momentos)"></span>
                </li>
            </template>
            <li x-show="!tratamientos.length" class="px-5 py-4 text-muted">{{ __('Sin medicamentos en curso.') }}</li>
        </ul>
        <p x-show="suspendidos().length" class="mt-4 rounded-lg bg-[#FFF8EB] p-4 text-[#92400E]">
            {{ __('Se suspenderá (se conserva su historial):') }} <strong x-text="suspendidos().join(', ')"></strong>
        </p>
    </div>

    <div class="flex justify-end gap-3 border-t border-borde pt-6">
        <button type="button" class="btn-secundario" @click="revisando = false">{{ __('Volver a editar') }}</button>
        <button type="submit" class="btn-primario"><x-lucide-check class="size-5" aria-hidden="true" />{{ __('Confirmar y guardar') }}</button>
    </div>
</section>

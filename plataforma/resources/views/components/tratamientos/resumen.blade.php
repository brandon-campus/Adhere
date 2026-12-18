@props(['enfermedades' => null])

{{-- Vista previa antes de guardar el tratamiento ("Enalapril 20 mg 1-0-0"). Dentro de un x-data="tratamientoIndicado(…)".
     Con data-revisando, la página oculta su introducción (group-has-[[data-revisando]]).
     - enfermedades (id => nombre): solo donde también se editan las enfermedades. --}}
<section x-show="revisando" x-cloak :data-revisando="revisando" aria-labelledby="t-resumen" class="space-y-6">
    <div>
        <h2 id="t-resumen" x-ref="resumen" tabindex="-1" class="font-display text-3xl leading-tight font-bold text-[#0B1220] outline-none">{{ __('Vista previa del tratamiento') }}</h2>
        <p class="mt-4 flex gap-3 rounded-xl bg-[#FFF8EB] p-4 text-[#92400E]">
            <x-lucide-eye class="mt-0.5 size-5 shrink-0" aria-hidden="true" />
            <span><strong>{{ __('Todavía no se ha guardado.') }}</strong> {{ __('Comprueba que todo sea correcto y confirma.') }}</span>
        </p>
    </div>

    <x-tratamientos.tarjetas :enfermedades="$enfermedades" />

    <p x-show="suspendidos().length" class="rounded-lg bg-[#FFF8EB] p-4 text-[#92400E]">
        {{ __('Se suspenderá (se conserva su historial):') }} <strong x-text="suspendidos().join(', ')"></strong>
    </p>

    <div class="flex justify-end gap-3 border-t border-borde pt-6">
        <button type="button" class="btn-secundario" @click="revisando = false"><x-lucide-pencil class="size-5" aria-hidden="true" />{{ __('Volver a editar') }}</button>
        <button type="submit" class="btn-primario"><x-lucide-check class="size-5" aria-hidden="true" />{{ __('Confirmar y guardar') }}</button>
    </div>
</section>

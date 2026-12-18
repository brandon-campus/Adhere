@props(['terminados'])

{{-- Inicio sin tomas: medicamentos cuya duración ya terminó. --}}
<div class="flex items-start gap-3">
    <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-navy-50 text-navy"><x-lucide-calendar-check class="size-5" aria-hidden="true" /></span>
    <div>
        <ul class="space-y-1 font-semibold text-navy">
            @foreach ($terminados as $tratamiento)
                <li>{{ __('Tu tratamiento de :medicamento terminó el :fecha.', [
                    'medicamento' => $tratamiento->farmaco->nombre_comercial,
                    'fecha' => $tratamiento->pautaVigente->fin->locale(app()->getLocale())->isoFormat(__('D [de] MMMM')),
                ]) }}</li>
            @endforeach
        </ul>
        <p class="mt-1 text-muted">{{ trans_choice('Si tu médico te lo ha renovado, pídele que lo actualice.|Si tu médico te los ha renovado, pídele que los actualice.', $terminados->count()) }}</p>
    </div>
</div>

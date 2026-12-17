<x-layouts.paciente :titulo="__('Anotado')">
    @php
        $conRecomendacion = $tomas->flatMap->reportesBarrera->filter(fn ($r) => $r->barrera && filled($r->barrera->recomendacion))->unique('barrera_id');
        $farmacos = $tomas->map(fn ($toma) => $toma->tratamiento->farmaco)->unique('id')->filter(fn ($farmaco) => filled($farmaco->dosis_olvidada));
    @endphp

    <div class="flex items-center gap-3">
        <span class="flex size-11 items-center justify-center rounded-full bg-navy-50 text-navy"><x-lucide-clipboard-check class="size-5" aria-hidden="true" /></span>
        <h1 class="text-2xl font-bold">{{ __('Anotado') }}</h1>
    </div>
    <p class="mt-2">{{ __('Gracias por contárnoslo. Si te apetece resolver alguna duda o ver ideas para este momento, aquí tienes el asistente.') }}</p>

    @if ($conRecomendacion->isNotEmpty())
        <section class="mt-6 space-y-3" aria-labelledby="titulo-reco">
            <h2 id="titulo-reco" class="text-lg font-bold">{{ __('Qué puedes hacer') }}</h2>
            @foreach ($conRecomendacion as $reporte)
                <article class="card p-4">
                    <h3 class="font-sans font-bold text-navy">{{ $reporte->barrera->texto }}</h3>
                    <p class="mt-1">{{ $reporte->barrera->recomendacion }}</p>
                </article>
            @endforeach
        </section>
    @endif

    @foreach ($farmacos as $farmaco)
        <details class="card group mt-4">
            <summary class="flex min-h-14 cursor-pointer list-none items-center gap-3 px-4 font-semibold text-navy">
                <x-lucide-clock-alert class="size-5 text-[#A15C00]" aria-hidden="true" />
                <span class="flex-1">
                    {{ __('Qué hacer si olvidé una dosis') }}
                    @if ($farmacos->count() > 1)
                        <span class="block text-sm font-normal text-muted">{{ $farmaco->nombre_comercial }}</span>
                    @endif
                </span>
                <x-lucide-chevron-down class="size-5 transition group-open:rotate-180" aria-hidden="true" />
            </summary>
            <p class="border-t border-borde px-4 py-3 whitespace-pre-line">{{ $farmaco->dosis_olvidada }}</p>
        </details>
    @endforeach

    <div class="mt-auto flex flex-col gap-3 pt-8">
        <a href="{{ route('paciente.asistente') }}" class="btn-primario w-full">{{ __('Resolver dudas con el asistente') }}</a>
        <a href="{{ route('paciente.inicio') }}" class="btn-secundario w-full">{{ __('Volver al inicio') }}</a>
    </div>
</x-layouts.paciente>

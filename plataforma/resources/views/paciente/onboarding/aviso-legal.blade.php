<x-layouts.paciente :titulo="__('Aviso legal y privacidad')">
    <a href="{{ route('paciente.bienvenida') }}" class="btn-texto -ml-2 self-start"><x-lucide-arrow-left class="size-5" aria-hidden="true" />{{ __('Atrás') }}</a>
    <h1 class="mt-2 text-2xl font-bold">{{ __('Aviso legal y privacidad') }}</h1>

    @if ($aviso)
        <section class="card mt-5 p-5" aria-labelledby="t-aviso-legal">
            <h2 id="t-aviso-legal" class="mb-2 text-lg font-bold">{{ __('Aviso legal') }}</h2>
            <x-paciente.documento-legal :documento="$aviso" />
        </section>
    @else
        <div class="mt-5 flex gap-3 rounded-card border border-critico/30 bg-critico-50 p-4" role="note">
            <x-lucide-circle-alert class="mt-0.5 size-5 shrink-0 text-critico" aria-hidden="true" />
            <p>{{ __('Adhere no diagnostica, no sustituye la consulta médica ni modifica el tratamiento. Es una herramienta de apoyo con información educativa y de acompañamiento.') }}</p>
        </div>
    @endif

    <x-paciente.hoja-informacion class="mt-3" />

    <h2 class="mt-6 text-lg font-bold">{{ __('Política de privacidad') }}</h2>
    @if ($politica)
        <x-paciente.consentimiento :$politica :accion="route('paciente.aviso-legal.store')" :boton="__('Siguiente')" />
    @else
        <p class="card mt-4 p-5 text-muted">{{ __('La política de privacidad no está disponible en este momento. Sin ella no es posible registrarse.') }}</p>
    @endif
</x-layouts.paciente>

<x-layouts.paciente :titulo="__('Aviso legal y privacidad')">
    <a href="{{ route('paciente.bienvenida') }}" class="btn-texto -ml-2 self-start"><x-lucide-arrow-left class="size-5" aria-hidden="true" />{{ __('Atrás') }}</a>
    <h1 class="mt-2 text-2xl font-bold">{{ __('Aviso legal y privacidad') }}</h1>

    <div class="mt-5 flex gap-3 rounded-card border border-critico/30 bg-critico-50 p-4" role="note">
        <x-lucide-circle-alert class="mt-0.5 size-5 shrink-0 text-critico" aria-hidden="true" />
        <p>{{ __('Adhere no diagnostica, no sustituye la consulta médica ni modifica el tratamiento. Es una herramienta de apoyo con información educativa y de acompañamiento.') }}</p>
    </div>

    <section class="card mt-4 max-h-[46dvh] overflow-y-auto p-5 md:max-h-80" tabindex="0" aria-label="{{ __('Texto del aviso legal') }}">
        @if ($aviso)
            <div class="space-y-3 [&_strong]:text-navy">
                {!! \Illuminate\Support\Str::markdown($aviso->contenido, ['html_input' => 'strip', 'allow_unsafe_links' => false]) !!}
            </div>
            <p class="mt-4 text-sm text-muted">{{ __('Versión') }} {{ $aviso->version }}</p>
        @else
            <p class="text-muted">{{ __('El aviso legal no está disponible en este momento.') }}</p>
        @endif
    </section>

    <form method="POST" action="{{ route('paciente.aviso-legal.store') }}" class="mt-5 flex flex-1 flex-col" x-data="{ acepto: @js((bool) old('acepto', $aceptado)) }">
        @csrf
        <label class="flex cursor-pointer items-start gap-3 rounded-xl border-2 p-4 transition" :class="acepto ? 'border-navy bg-navy-50' : 'border-borde bg-white'">
            <input type="checkbox" name="acepto" value="1" x-model="acepto" class="mt-0.5 size-6 shrink-0 accent-navy">
            <span class="font-semibold text-navy">{{ __('He leído y acepto el aviso legal y la política de privacidad') }}</span>
        </label>
        @error('acepto')
            <p class="campo-error" role="alert">{{ $message }}</p>
        @enderror

        <div class="mt-auto pt-8">
            <button type="submit" class="btn-primario w-full" :disabled="!acepto" @disabled(! $aviso)>{{ __('Siguiente') }}</button>
        </div>
    </form>
</x-layouts.paciente>

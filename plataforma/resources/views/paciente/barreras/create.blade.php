<x-layouts.paciente :titulo="__('¿Por qué no la has tomado?')">
    @php
        $principales = $opciones->get(\App\Enums\MenuBarrera::Principal->value, collect());
        $otras = $opciones->get(\App\Enums\MenuBarrera::Otro->value, collect());
        $otra = \App\Http\Requests\Paciente\BarrerasRequest::OTRA;
        $elegido = (string) old('motivo', '');
        $enOtras = $elegido === $otra || $otras->contains(fn ($barrera) => (string) $barrera->id === $elegido);
    @endphp

    {{-- Un solo motivo. "Otro motivo" reemplaza la lista por la segunda; "Atrás" vuelve a la primera. --}}
    <div class="flex flex-1 flex-col" x-data="{ motivo: @js($elegido), otras: @js($enOtras), cambiar(valor) { this.motivo = ''; this.otras = valor; this.$nextTick(() => this.$refs.titulo.focus()) } }">
        <a href="{{ route('paciente.inicio') }}" @click="if (otras) { $event.preventDefault(); cambiar(false) }" class="btn-texto -ml-2 self-start"><x-lucide-arrow-left class="size-5" aria-hidden="true" />{{ __('Atrás') }}</a>
        <h1 x-ref="titulo" tabindex="-1" class="mt-2 text-2xl font-bold outline-none">{{ __('¿Por qué no la has tomado?') }}</h1>
        <p class="mt-1 text-muted"><strong class="text-navy">{{ $toma->tratamiento->nombreConDosis() }}</strong> · <span class="tnum">{{ $toma->programada_para->format('H:i') }}</span></p>

        <form method="POST" action="{{ route('paciente.tomas.barreras.store', $toma) }}" class="flex flex-1 flex-col">
            @csrf

            <fieldset x-show="!otras" class="mt-5 space-y-2">
                <legend class="sr-only">{{ __('Motivo') }}</legend>
                @foreach ($principales as $barrera)
                    <x-paciente.motivo :valor="$barrera->id" :texto="$barrera->texto" />
                @endforeach
                <button type="button" class="opcion min-h-16 cursor-pointer text-lg" @click="cambiar(true)">
                    {{ __('Otro motivo') }}<x-lucide-chevron-right class="size-6 shrink-0" aria-hidden="true" />
                </button>
            </fieldset>

            <fieldset x-show="otras" x-cloak class="mt-5 space-y-2">
                <legend class="sr-only">{{ __('Otro motivo') }}</legend>
                @foreach ($otras as $barrera)
                    <x-paciente.motivo :valor="$barrera->id" :texto="$barrera->texto" />
                @endforeach
                <x-paciente.motivo :valor="$otra" :texto="__('Otra cosa distinta')" :ayuda="__('Cuéntaselo al asistente')" />
            </fieldset>

            @error('motivo')
                <p class="campo-error" role="alert">{{ $message }}</p>
            @enderror

            <div class="sticky bottom-0 -mx-6 mt-auto border-t border-borde bg-fondo/95 px-6 pt-3 pb-[max(1rem,env(safe-area-inset-bottom))] backdrop-blur md:static md:mx-0 md:border-0 md:bg-transparent md:px-0 md:pt-8 md:pb-0 md:backdrop-blur-none">
                <button type="submit" class="btn-primario w-full" :disabled="!motivo">{{ __('Guardar') }}</button>
            </div>
        </form>
    </div>
</x-layouts.paciente>

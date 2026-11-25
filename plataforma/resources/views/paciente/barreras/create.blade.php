<x-layouts.paciente :titulo="__('¿Por qué no la has tomado?')">
    @php $elegidas = collect(old('barreras', []))->map(fn ($id) => (int) $id); @endphp

    <a href="{{ route('paciente.inicio') }}" class="btn-texto -ml-2 self-start"><x-lucide-arrow-left class="size-5" aria-hidden="true" />{{ __('Atrás') }}</a>
    <h1 class="mt-2 text-2xl font-bold">{{ __('¿Por qué no la has tomado?') }}</h1>
    <p class="mt-1 text-muted"><strong class="text-navy">{{ $toma->tratamiento->farmaco->nombre_comercial }}</strong> · <span class="tnum">{{ $toma->programada_para->format('H:i') }}</span></p>
    <p class="mt-1 text-muted">{{ __('Puedes elegir más de una opción.') }}</p>

    <form method="POST" action="{{ route('paciente.tomas.barreras.store', $toma) }}" class="flex flex-1 flex-col"
          x-data="{ cantidad: {{ $elegidas->count() }}, otro: @js(old('otro', '')) }">
        @csrf

        <ul class="mt-5 space-y-2">
            @foreach ($barreras as $barrera)
                <li>
                    <label class="opcion min-h-16 cursor-pointer text-lg has-checked:border-navy has-checked:bg-navy-50 has-focus-visible:outline-3 has-focus-visible:outline-navy">
                        <span>{{ $barrera->texto }}</span>
                        <input type="checkbox" name="barreras[]" value="{{ $barrera->id }}" class="peer sr-only" @checked($elegidas->contains($barrera->id))
                               @change="cantidad += $event.target.checked ? 1 : -1">
                        <span class="flex size-7 shrink-0 items-center justify-center rounded-md border-2 border-[#B8C2D0] text-white peer-checked:border-navy peer-checked:bg-navy" aria-hidden="true">
                            <x-lucide-check class="size-4 stroke-3" />
                        </span>
                    </label>
                </li>
            @endforeach
        </ul>

        {{-- Otro motivo: solo en la vista completa (PRD §5.7) --}}
        @unless ($sencilla)
            <div class="mt-4">
                <label for="otro" class="campo-label">{{ __('Otro motivo') }} <span class="font-normal text-muted">({{ __('opcional') }})</span></label>
                <textarea id="otro" name="otro" class="campo min-h-24 py-3" maxlength="300" x-model="otro" placeholder="{{ __('Escríbelo con tus palabras') }}"></textarea>
            </div>
        @endunless

        @error('barreras')
            <p class="campo-error" role="alert">{{ $message }}</p>
        @enderror

        <div class="sticky bottom-0 -mx-6 mt-auto border-t border-borde bg-fondo/95 px-6 pt-3 pb-[max(1rem,env(safe-area-inset-bottom))] backdrop-blur md:static md:mx-0 md:border-0 md:bg-transparent md:px-0 md:pt-8 md:pb-0 md:backdrop-blur-none">
            <button type="submit" class="btn-primario w-full" :disabled="cantidad === 0 && !otro.trim()">
                {{ __('Guardar') }}<span x-show="cantidad > 0" x-text="`(${cantidad})`"></span>
            </button>
        </div>
    </form>
</x-layouts.paciente>

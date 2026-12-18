<x-layouts.clinico :titulo="__('Tratamiento indicado')" activa="pacientes">
    <div class="mx-auto max-w-3xl">
        <a href="{{ route('clinico.pacientes.index') }}" class="inline-flex min-h-11 items-center gap-2 font-semibold text-navy hover:underline">
            <x-lucide-arrow-left class="size-5" aria-hidden="true" />{{ __('Volver a pacientes') }}
        </a>

        <div class="group mt-3 rounded-[1.75rem] bg-white p-9 shadow-card">
            <p class="font-mono text-base font-bold text-[#475569]">{{ $paciente->codigo }}</p>
            <h1 class="mt-1 group-has-[[data-revisando]]:sr-only font-display text-3xl leading-tight font-bold text-[#0B1220]">{{ __('Tratamiento indicado') }}</h1>
            <p class="mt-2 group-has-[[data-revisando]]:hidden text-[#475569]">{{ __('El paciente lo verá ya cargado al registrarse con su código y solo podrá elegir las horas. Si añade otro medicamento, lo verás en su ficha.') }}</p>

            <form method="POST" action="{{ route('clinico.pacientes.tratamiento.update', $paciente) }}" class="mt-8 space-y-8 group-has-[[data-revisando]]:mt-1" novalidate
                  x-data="tratamientoIndicado({
                      farmacos: @js($farmacos),
                      iniciales: @js(old('tratamientos') ?? $iniciales),
                      enfermedades: @js(collect(old('enfermedades', $enfermedadesPaciente))->map(fn ($id) => (int) $id)->values()),
                  })"
                  @submit="revisar($event)">
                @csrf
                @method('PUT')

                <x-tratamientos.resumen :enfermedades="$enfermedades->pluck('nombre', 'id')" />

                <div x-show="!revisando" class="space-y-8">
                <fieldset>
                    <legend class="campo-label">{{ __('Enfermedades') }}</legend>
                    <div class="flex flex-wrap gap-2.5">
                        @foreach ($enfermedades as $enfermedad)
                            <label class="flex min-h-11 cursor-pointer items-center gap-2 rounded-full border-2 px-4 font-semibold transition has-focus-visible:outline-3 has-focus-visible:outline-navy"
                                   :class="enfermedades.includes({{ $enfermedad->id }}) ? 'border-navy bg-navy text-white' : 'border-borde bg-white text-navy hover:bg-fondo'">
                                <input type="checkbox" name="enfermedades[]" value="{{ $enfermedad->id }}" class="sr-only"
                                       :checked="enfermedades.includes({{ $enfermedad->id }})" @change="alternarEnfermedad({{ $enfermedad->id }})">
                                {{ $enfermedad->nombre }}
                            </label>
                        @endforeach
                    </div>
                </fieldset>

                <x-tratamientos.editor :legend="__('Medicamentos')" :ayuda="__('Elige cada medicamento de la biblioteca e indica su dosis, pauta (mañana - tarde - noche), días y duración. La hora la elegirá el paciente.')" :libre="false" por-momentos />

                <p x-show="!tratamientos.length" x-cloak class="rounded-lg bg-fondo p-4 text-sm text-muted">{{ __('Sin medicamentos: el paciente los añadirá al registrarse.') }}</p>

                <div class="flex justify-end gap-3 border-t border-borde pt-6">
                    <a href="{{ route('clinico.pacientes.index') }}" class="btn-secundario">{{ __('Cancelar') }}</a>
                    <button type="submit" class="btn-primario"><x-lucide-check class="size-5" aria-hidden="true" />{{ __('Revisar y guardar') }}</button>
                </div>
                </div>
            </form>
        </div>
    </div>
</x-layouts.clinico>

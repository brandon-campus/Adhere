<x-layouts.clinico :titulo="__('Editar tratamiento')" activa="pacientes">
    <div class="mx-auto max-w-3xl">
        <a href="{{ route('clinico.pacientes.show', $paciente) }}" class="inline-flex min-h-11 items-center gap-2 font-semibold text-navy hover:underline">
            <x-lucide-arrow-left class="size-5" aria-hidden="true" />{{ __('Volver a la ficha') }}
        </a>

        <div class="group mt-3 rounded-[1.75rem] bg-white p-9 shadow-card">
            <p class="font-mono text-base font-bold text-[#475569]">{{ $paciente->codigo }}</p>
            <h1 class="mt-1 group-has-[[data-revisando]]:sr-only font-display text-3xl leading-tight font-bold text-[#0B1220]">{{ __('Editar tratamiento') }}</h1>
            <ul class="mt-3 group-has-[[data-revisando]]:hidden list-disc space-y-1 pl-5 text-[#475569]">
                <li>{{ __('Puedes añadir medicamentos, cambiar su dosis, pauta (mañana - tarde - noche), días o duración, y suspenderlos.') }}</li>
                <li>{{ __('El historial de tomas se conserva: solo se regeneran las tomas futuras.') }}</li>
                <li>{{ __('Si añades un medicamento o un momento del día, el paciente elegirá la hora en su app.') }}</li>
            </ul>

            <form method="POST" action="{{ route('clinico.pacientes.tratamiento-actual.update', $paciente) }}" class="mt-8 space-y-8 group-has-[[data-revisando]]:mt-1" novalidate
                  x-data="tratamientoIndicado({
                      farmacos: @js($farmacos),
                      iniciales: @js(old('tratamientos') ?? $iniciales),
                      enfermedades: @js($enfermedadesPaciente->map(fn ($id) => (int) $id)->values()),
                  })"
                  @submit="revisar($event)">
                @csrf
                @method('PUT')

                <x-tratamientos.resumen />

                <div x-show="!revisando" class="space-y-8">
                <x-tratamientos.editor :legend="__('Medicamentos en curso')" :libre="false" por-momentos />

                <p x-show="!tratamientos.length" x-cloak class="rounded-lg bg-[#FFF8EB] p-4 text-sm text-[#92400E]">{{ __('Se suspenderán todos los medicamentos del paciente.') }}</p>

                <div class="flex justify-end gap-3 border-t border-borde pt-6">
                    <a href="{{ route('clinico.pacientes.show', $paciente) }}" class="btn-secundario">{{ __('Cancelar') }}</a>
                    <button type="submit" class="btn-primario"><x-lucide-check class="size-5" aria-hidden="true" />{{ __('Revisar y guardar') }}</button>
                </div>
                </div>
            </form>
        </div>
    </div>
</x-layouts.clinico>

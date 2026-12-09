@php $titulo = $tratamiento ? __('Modificar medicamento') : __('Añadir medicamento'); @endphp
<x-layouts.clinico :titulo="$titulo" activa="pacientes">
    <div class="mx-auto max-w-3xl">
        <a href="{{ route('clinico.pacientes.show', $paciente) }}" class="inline-flex min-h-11 items-center gap-2 font-semibold text-navy hover:underline">
            <x-lucide-arrow-left class="size-5" aria-hidden="true" />{{ __('Volver a la ficha') }}
        </a>

        <div class="mt-3 rounded-[1.75rem] bg-white p-9 shadow-card">
            <p class="font-mono text-base font-bold text-[#475569]">{{ $paciente->codigo }}</p>
            <h1 class="mt-1 font-display text-3xl leading-tight font-bold text-[#0B1220]">{{ $titulo }}</h1>
            <p class="mt-3 text-[#475569]">
                {{ $tratamiento
                    ? __('El historial de tomas se conserva: solo se regeneran las tomas futuras.')
                    : __('Si añades un medicamento o un momento del día, el paciente elegirá la hora en su app.') }}
            </p>

            {{-- Un solo medicamento: el resto del tratamiento no se toca --}}
            <form method="POST" novalidate class="mt-8 space-y-8"
                  action="{{ $tratamiento ? route('clinico.pacientes.medicamentos.update', [$paciente, $tratamiento]) : route('clinico.pacientes.medicamentos.store', $paciente) }}"
                  x-data="tratamientoIndicado({
                      farmacos: @js($farmacos),
                      iniciales: @js(old('tratamientos') ? array_values(old('tratamientos')) : ($iniciales ?: [[]])),
                      enfermedades: @js($enfermedadesPaciente->map(fn ($id) => (int) $id)->values()),
                  })">
                @csrf
                @if ($tratamiento)
                    @method('PUT')
                @endif

                <x-tratamientos.editor :legend="__('Medicamento')" :libre="false" por-momentos unico />

                <div class="flex justify-end gap-3 border-t border-borde pt-6">
                    <a href="{{ route('clinico.pacientes.show', $paciente) }}" class="btn-secundario">{{ __('Cancelar') }}</a>
                    <button type="submit" class="btn-primario"><x-lucide-check class="size-5" aria-hidden="true" />{{ __('Guardar') }}</button>
                </div>
            </form>
        </div>
    </div>
</x-layouts.clinico>

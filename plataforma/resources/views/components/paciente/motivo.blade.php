{{-- Opción de "¿Por qué no la has tomado?". Necesita un x-data con `motivo`. --}}
@props(['valor', 'texto', 'ayuda' => null])

<label class="opcion min-h-16 cursor-pointer text-lg has-checked:border-navy has-checked:bg-navy-50 has-focus-visible:outline-3 has-focus-visible:outline-navy">
    <span>
        {{ $texto }}
        @if ($ayuda)
            <span class="block text-base font-normal text-muted">{{ $ayuda }}</span>
        @endif
    </span>
    <input type="radio" name="motivo" value="{{ $valor }}" x-model="motivo" class="peer sr-only">
    <span class="flex size-7 shrink-0 items-center justify-center rounded-full border-2 border-[#B8C2D0] text-white peer-checked:border-navy peer-checked:bg-navy" aria-hidden="true">
        <x-lucide-check class="size-4 stroke-3" />
    </span>
</label>

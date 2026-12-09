@props(['paciente'])

{{-- Entregar el código a un paciente pendiente sin copiarlo a mano: hoja para imprimir y mensaje para compartir.
     Sin datos de salud (ni enfermedad ni medicación). --}}
<div {{ $attributes->class('flex flex-wrap items-center gap-2') }}
     x-data="compartirRegistro(@js([
        'titulo' => __('Tu código de Adhere'),
        'texto' => \App\Support\MensajeRegistroPaciente::texto($paciente),
     ]))">
    <a href="{{ route('clinico.impresion.registro-paciente', $paciente) }}" target="_blank" rel="noopener" class="btn-secundario min-h-11 text-sm">
        <x-lucide-printer class="size-4" aria-hidden="true" />{{ __('Imprimir') }}
    </a>
    <button type="button" class="btn-secundario min-h-11 text-sm" @click="compartir()">
        <x-lucide-share-2 class="size-4" aria-hidden="true" x-show="puedeCompartir" x-cloak />
        <x-lucide-copy class="size-4" aria-hidden="true" x-show="!puedeCompartir" />
        <span x-text="puedeCompartir ? @js(__('Compartir')) : @js(__('Copiar mensaje'))">{{ __('Copiar mensaje') }}</span>
    </button>
    <p class="text-sm font-medium text-[#1E7A3F]" role="status" x-show="copiado" x-cloak>{{ __('Mensaje copiado. Pégalo en WhatsApp o en un correo.') }}</p>
    <p class="text-sm font-medium text-critico" role="alert" x-show="error" x-cloak>{{ __('No se pudo copiar. Selecciona el texto y cópialo a mano:') }}</p>
    <textarea x-show="error" x-cloak readonly class="campo mt-1 h-40 w-full text-sm" x-text="texto" @focus="$el.select()"></textarea>
</div>

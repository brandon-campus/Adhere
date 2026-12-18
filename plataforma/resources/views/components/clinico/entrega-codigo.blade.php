@props(['paciente'])

{{-- Entregar el código a un paciente pendiente sin copiarlo a mano: copiar el mensaje, hoja para imprimir y compartir.
     Sin datos de salud (ni enfermedad ni medicación). --}}
<div {{ $attributes->class('flex flex-wrap items-center gap-2') }}
     x-data="compartirRegistro(@js([
        'titulo' => __('Tu código de Adhere'),
        'texto' => \App\Support\MensajeRegistroPaciente::texto($paciente),
     ]))">
    <button type="button" class="btn-secundario min-h-11 text-sm" @click="copiar()">
        <x-lucide-copy class="size-4" aria-hidden="true" />{{ __('Copiar') }}
    </button>
    <a href="{{ route('clinico.impresion.registro-paciente', $paciente) }}" target="_blank" rel="noopener" class="btn-secundario min-h-11 text-sm">
        <x-lucide-printer class="size-4" aria-hidden="true" />{{ __('Imprimir') }}
    </a>
    {{-- Menú de compartir del sistema; si el navegador no lo tiene, se abre un correo con el mensaje. --}}
    <template x-if="puedeCompartir">
        <button type="button" class="btn-secundario min-h-11 text-sm" @click="compartir()">
            <x-lucide-share-2 class="size-4" aria-hidden="true" />{{ __('Compartir') }}
        </button>
    </template>
    <template x-if="!puedeCompartir">
        <a :href="`mailto:?subject=${encodeURIComponent(titulo)}&body=${encodeURIComponent(texto)}`" class="btn-secundario min-h-11 text-sm">
            <x-lucide-mail class="size-4" aria-hidden="true" />{{ __('Enviar por correo') }}
        </a>
    </template>
    <p class="w-full text-sm font-medium text-[#1E7A3F]" role="status" x-show="copiado" x-cloak>{{ __('Mensaje copiado. Pégalo en WhatsApp o en un correo.') }}</p>
    <p class="w-full text-sm font-medium text-critico" role="alert" x-show="error" x-cloak>{{ __('No se pudo copiar. Selecciona el texto y cópialo a mano:') }}</p>
    <textarea x-show="error" x-cloak readonly class="campo mt-1 h-40 w-full text-sm" x-text="texto" @focus="$el.select()"></textarea>
</div>

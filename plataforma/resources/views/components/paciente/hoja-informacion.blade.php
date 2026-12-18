{{-- Enlace a la Hoja de Información al Participante. Solo aparece si se configuró su dirección en administración. --}}
@php $url = app(\App\Services\Ajustes::class)->get('hoja_informacion_url'); @endphp

@if (filled($url))
    <a href="{{ $url }}" target="_blank" rel="noopener" {{ $attributes->class('btn-secundario w-full') }}>
        <x-lucide-download class="size-5 shrink-0" aria-hidden="true" />{{ __('Descargar Hoja de Información al Participante') }}
    </a>
@endif

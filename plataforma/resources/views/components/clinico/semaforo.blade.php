{{-- Cuadrado del semáforo: color + icono, para no depender solo del color (accesible para daltónicos). --}}
@props(['nivel', 'tamano' => 'sm'])

@php
    $clases = match ($nivel) {
        \App\Enums\NivelAdherencia::Buena => 'bg-ok text-white',
        \App\Enums\NivelAdherencia::Mejorable => 'bg-mejorable text-navy',
        \App\Enums\NivelAdherencia::Critica => 'bg-critico text-white',
        \App\Enums\NivelAdherencia::SinDatos => 'bg-borde text-muted',
    };
    $caja = $tamano === 'lg' ? 'size-10 rounded-lg' : 'size-6 rounded-md';
    $icono = $tamano === 'lg' ? 'size-5' : 'size-3.5';
@endphp

<span {{ $attributes->class(["flex shrink-0 items-center justify-center {$caja} {$clases}"]) }} title="{{ $nivel->etiqueta() }}">
    @switch($nivel)
        @case(\App\Enums\NivelAdherencia::Buena)
            <x-lucide-check class="{{ $icono }} stroke-[2.6]" aria-hidden="true" />
            @break
        @case(\App\Enums\NivelAdherencia::Mejorable)
            <x-lucide-triangle-alert class="{{ $icono }} stroke-[2.6]" aria-hidden="true" />
            @break
        @case(\App\Enums\NivelAdherencia::Critica)
            <x-lucide-octagon-alert class="{{ $icono }} stroke-[2.6]" aria-hidden="true" />
            @break
        @default
            <x-lucide-minus class="{{ $icono }}" aria-hidden="true" />
    @endswitch
    <span class="sr-only">{{ $nivel->etiqueta() }}</span>
</span>

@props(['nivel'])

@php
    [$pill, $punto] = match ($nivel) {
        \App\Enums\NivelAdherencia::Buena => ['bg-ok-50 text-[#1E7A3F] border-ok/30', 'bg-ok'],
        \App\Enums\NivelAdherencia::Mejorable => ['bg-mejorable-50 text-[#8A4B00] border-mejorable/40', 'bg-mejorable'],
        \App\Enums\NivelAdherencia::Critica => ['bg-critico-50 text-[#B42318] border-critico/30', 'bg-critico'],
        \App\Enums\NivelAdherencia::SinDatos => ['bg-fondo text-muted border-borde', 'bg-[#B8C2D0]'],
    };
@endphp

<span {{ $attributes->class(["pill {$pill}"]) }}>
    <span class="size-1.5 rounded-full {{ $punto }}" aria-hidden="true"></span>{{ $nivel->etiqueta() }}
</span>

{{-- Cuadrado del semáforo (color liso, según el diseño). El nivel se anuncia a lectores de pantalla y en el title. --}}
@props(['nivel', 'tamano' => 'sm'])

@php
    $color = match ($nivel) {
        \App\Enums\NivelAdherencia::Buena => 'bg-[#8BC34A]',
        \App\Enums\NivelAdherencia::Mejorable => 'bg-[#FF8A00]',
        \App\Enums\NivelAdherencia::Critica => 'bg-[#FF3341]',
        \App\Enums\NivelAdherencia::SinDatos => 'bg-[#D5DCE6]',
    };
    $caja = match ($tamano) {
        'xl' => 'size-11 rounded-md',
        'lg' => 'size-10 rounded-lg',
        'md' => 'size-8 rounded-md',
        default => 'size-6 rounded-md',
    };
@endphp

<span {{ $attributes->merge(['title' => $nivel->etiqueta()])->class(["block shrink-0 {$caja} {$color}"]) }}>
    <span class="sr-only">{{ $nivel->etiqueta() }}</span>
</span>

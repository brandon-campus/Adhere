@props([
    /*
     * Logo de Adhere. El original es para fondo oscuro (la "D" y el texto son blancos):
     * - icono / imagotipo-fondo: sobre el cuadrado azul de la marca, para fondos claros.
     * - isotipo / imagotipo: transparentes, solo sobre fondos oscuros.
     */
    'variante' => 'icono',
    // Vacío cuando el nombre "Adhere" ya está escrito al lado (la imagen es decorativa).
    'alt' => '',
])

@php
    $archivos = [
        'icono' => ['marca/icono.png', 256, 256],
        'imagotipo-fondo' => ['marca/imagotipo-fondo.png', 480, 480],
        'isotipo' => ['marca/isotipo.png', 480, 332],
        'imagotipo' => ['marca/imagotipo.png', 480, 436],
    ];
    [$archivo, $ancho, $alto] = $archivos[$variante] ?? $archivos['icono'];
@endphp

<img src="{{ asset($archivo) }}" alt="{{ $alt }}" width="{{ $ancho }}" height="{{ $alto }}" {{ $attributes }}>

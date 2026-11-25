{{--
    Avatar del asistente. MARCADOR DE POSICIÓN: la clienta elegirá la imagen final.
    Para cambiarlo, basta con tocar este archivo (se usa en todas las burbujas del asistente).
    Requisitos: nada de robots ni del logo de Adhere; decorativo (el texto de la burbuja ya identifica al asistente).
--}}
@props(['tamano' => 'normal'])

<span {{ $attributes->class([
    'flex shrink-0 items-center justify-center rounded-full border border-navy/15 bg-navy-50 text-navy',
    'size-9' => $tamano === 'normal',
    'size-11' => $tamano === 'grande',
]) }} aria-hidden="true">
    <x-lucide-heart-handshake @class(['size-5' => $tamano === 'normal', 'size-6' => $tamano === 'grande']) />
</span>

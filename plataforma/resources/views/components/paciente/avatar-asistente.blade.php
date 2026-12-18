{{--
    Avatar del asistente: el robot de Adhere, dibujado en SVG con los colores de la marca.
    Si la clienta envía su propia imagen, basta con cambiar este archivo (se usa en todas las burbujas).
    Es decorativo (el texto de la burbuja ya identifica al asistente).
--}}
@props(['tamano' => 'normal'])

<span {{ $attributes->class([
    'flex shrink-0 items-center justify-center overflow-hidden rounded-full border border-navy/15 bg-navy-50',
    'size-9' => $tamano === 'normal',
    'size-11' => $tamano === 'grande',
]) }} aria-hidden="true">
    <svg viewBox="0 0 48 48" class="size-full" focusable="false">
        {{-- Antena --}}
        <path d="M24 13V8" class="stroke-navy" stroke-width="2.5" stroke-linecap="round" />
        <circle cx="24" cy="7" r="3" class="fill-salud" />
        {{-- Orejas --}}
        <rect x="6" y="21" width="5" height="10" rx="2.5" class="fill-salud-600" />
        <rect x="37" y="21" width="5" height="10" rx="2.5" class="fill-salud-600" />
        {{-- Cabeza y pantalla --}}
        <rect x="9" y="13" width="30" height="26" rx="10" class="fill-navy" />
        <rect x="13" y="18" width="22" height="16" rx="7" class="fill-white" />
        {{-- Ojos y sonrisa --}}
        <circle cx="19.5" cy="24.5" r="2.8" class="fill-navy" />
        <circle cx="28.5" cy="24.5" r="2.8" class="fill-navy" />
        <path d="M20 29.5q4 3 8 0" fill="none" class="stroke-salud-600" stroke-width="2.2" stroke-linecap="round" />
        {{-- Hombros --}}
        <path d="M14 48c0-5 4-7 10-7s10 2 10 7z" class="fill-navy" />
    </svg>
</span>

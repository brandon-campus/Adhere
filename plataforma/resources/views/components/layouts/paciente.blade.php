{{--
    Layout de la app del paciente.
    - Con `pestana`: pantalla con navegación (barra inferior en móvil/tablet, lateral en escritorio).
    - Sin `pestana`: pantalla de flujo (onboarding, barreras), tarjeta centrada desde tablet.
--}}
@props(['titulo', 'pestana' => null])

@php
    $paciente = auth('paciente')->user();
    $vista = $paciente?->vista->value ?? 'completa';
    $letra = $paciente?->tamano_letra ?? 16;
@endphp

<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-vista="{{ $vista }}" style="font-size: {{ $letra }}px">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#14284B">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="Adhere">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @if ($paciente)
        <meta name="vapid-public-key" content="{{ config('webpush.vapid.public_key') }}">
        <meta name="push-suscripcion-url" content="{{ route('paciente.push.store') }}">
    @endif
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <x-marca.favicon />
    <title>{{ $titulo }} · Adhere</title>
    @unless ($paciente)
        {{-- Durante el registro, las preferencias elegidas aún no están en el servidor. --}}
        <script>try{var p=JSON.parse(localStorage.getItem('adhere.prefs')||'{}');if(p.letra){document.documentElement.style.fontSize=p.letra+'px'}if(p.vista){document.documentElement.dataset.vista=p.vista}}catch(e){}</script>
    @endunless
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body>
    @if ($pestana)
        {{-- Marca (móvil y tablet; en escritorio va en la barra lateral) --}}
        <div class="sticky top-0 z-20 flex items-center justify-center gap-2 bg-[#1F1F1F] px-5 py-2.5 text-sm text-white lg:hidden" style="padding-top: max(0.625rem, env(safe-area-inset-top))">
            <x-marca.logo variante="isotipo" class="h-5 w-auto" />
            <span><span class="font-display font-bold">adhere</span> by <span class="font-semibold">{{ config('adhere.autora') }}</span></span>
        </div>
        <div class="app-tab">
            <div class="contenido">
                {{ $slot }}
            </div>
        </div>
        <x-paciente.navegacion :activa="$pestana" />
    @else
        <main class="app-shell px-6 pt-8 pb-8">
            {{ $slot }}
        </main>
    @endif

    {{-- Mensajes breves (registro de toma, avisos) --}}
    @if (session('estado') || session('aviso'))
        <div class="aviso-flotante" aria-live="polite" x-data="{ visible: true }" x-init="setTimeout(() => visible = false, 4000)">
            <p x-show="visible" x-transition.opacity class="flex items-center gap-2 rounded-full bg-navy px-5 py-3 font-semibold text-white shadow-flotante">
                @if (session('estado'))
                    <x-lucide-check class="size-5 text-salud" aria-hidden="true" />{{ session('estado') }}
                @else
                    <x-lucide-info class="size-5 text-aviso" aria-hidden="true" />{{ session('aviso') }}
                @endif
            </p>
        </div>
    @endif

    @livewireScripts
    <script>
        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.register(@js(asset('sw.js')), { scope: @js(url('/').'/') })
                // Mantiene viva la suscripción push si el paciente ya dio permiso.
                .then(() => window.adhereActivarPush?.())
                .catch(() => {});
        }
    </script>
</body>
</html>

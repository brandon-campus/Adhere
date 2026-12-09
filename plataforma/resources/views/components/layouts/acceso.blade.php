@props(['titulo'])

<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <x-marca.favicon />
    <title>{{ $titulo }} · Adhere</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="bg-[#0D253F]">
    <main class="flex min-h-dvh items-center justify-center p-6">
        <div class="card w-full max-w-md p-8 shadow-flotante">
            <div class="flex items-center gap-3">
                <x-marca.logo class="size-11" />
                <div>
                    <p class="font-display text-xl font-bold text-navy">Adhere</p>
                    <p class="text-xs font-semibold tracking-wide text-muted uppercase">{{ __('Panel clínico') }}</p>
                </div>
            </div>
            <h1 class="mt-8 text-2xl font-bold">{{ $titulo }}</h1>

            @if (session('estado'))
                <p class="mt-4 flex items-center gap-2 rounded-lg border border-ok/30 bg-ok-50 px-4 py-3 text-sm font-medium text-[#1E7A3F]" role="status">
                    <x-lucide-check class="size-5 shrink-0" aria-hidden="true" />{{ session('estado') }}
                </p>
            @endif

            {{ $slot }}
        </div>
    </main>
    @livewireScripts
</body>
</html>

@props(['titulo'])

<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" href="{{ asset('icono.svg') }}" type="image/svg+xml">
    <title>{{ $titulo }} · Adhere</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="bg-[#0D253F]">
    <main class="flex min-h-dvh items-center justify-center p-6">
        <div class="card w-full max-w-md p-8 shadow-flotante">
            <div class="flex items-center gap-3">
                <img src="{{ asset('icono.svg') }}" alt="" class="size-11 rounded-xl">
                <div>
                    <p class="font-display text-xl font-bold text-navy">Adhere</p>
                    <p class="text-xs font-semibold tracking-wide text-muted uppercase">{{ __('Panel clínico') }}</p>
                </div>
            </div>
            <h1 class="mt-8 text-2xl font-bold">{{ $titulo }}</h1>

            {{ $slot }}
        </div>
    </main>
    @livewireScripts
</body>
</html>

@props(['titulo', 'activa' => null])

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
<body class="text-[15px]">
    <x-clinico.barra-lateral :activa="$activa" />

    <div class="panel">
        <main class="panel-contenido">
            @if (session('estado'))
                <p class="mb-6 flex items-center gap-2 rounded-lg border border-ok/30 bg-ok-50 px-4 py-3 font-medium text-[#1E7A3F]" role="status">
                    <x-lucide-check class="size-5" aria-hidden="true" />{{ session('estado') }}
                </p>
            @endif

            {{ $slot }}
        </main>
    </div>
    @livewireScripts
</body>
</html>

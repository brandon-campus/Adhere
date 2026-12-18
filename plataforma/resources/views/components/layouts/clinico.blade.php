@props(['titulo', 'activa' => null])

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
<body class="text-[15px]">
    <x-clinico.barra-lateral :activa="$activa" />

    <div class="panel">
        <main class="panel-contenido">
            @if (session('estado'))
                @php
                    // Recién dado de alta: se ofrece entregar el código (imprimir o compartir).
                    $pacienteCreado = session('paciente_creado')
                        ? \App\Models\Paciente::query()->where('codigo', session('paciente_creado'))->where('estado', \App\Enums\EstadoPaciente::Pendiente)->first()
                        : null;
                @endphp
                <div class="mb-6 flex flex-wrap items-center justify-between gap-3 rounded-lg border border-ok/30 bg-ok-50 px-4 py-3" role="status">
                    <p class="flex items-center gap-2 font-medium text-[#1E7A3F]">
                        <x-lucide-check class="size-5 shrink-0" aria-hidden="true" />{{ session('estado') }}
                    </p>
                    @if ($pacienteCreado && auth()->user()?->can('update', $pacienteCreado))
                        <x-clinico.entrega-codigo :paciente="$pacienteCreado" />
                    @endif
                </div>
            @endif

            {{ $slot }}
        </main>
    </div>
    <x-dialogo-confirmacion />
    @livewireScripts
</body>
</html>

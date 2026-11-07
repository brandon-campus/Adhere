@props(['activa' => null])

@php
    $enlace = fn (bool $activo): string => $activo
        ? 'bg-white/12 font-semibold text-white'
        : 'text-white/75 hover:bg-white/8 hover:text-white';
@endphp

<aside class="fixed inset-y-0 left-0 z-30 flex w-64 flex-col bg-[#0D253F] px-4 py-6 text-white">
    <a href="{{ route('clinico.pacientes.index') }}" class="mb-8 flex items-center gap-3 px-2">
        <img src="{{ asset('icono.svg') }}" alt="" class="size-10 rounded-xl ring-1 ring-white/15">
        <span>
            <span class="block font-display text-lg leading-tight font-bold">Adhere</span>
            <span class="block text-xs tracking-wide text-white/60 uppercase">{{ __('Panel clínico') }}</span>
        </span>
    </a>

    <nav aria-label="{{ __('Panel clínico') }}" class="space-y-1">
        <a href="{{ route('clinico.pacientes.index') }}" @if ($activa === 'pacientes') aria-current="page" @endif
           class="flex min-h-11 items-center gap-3 rounded-lg px-3 text-[15px] transition {{ $enlace($activa === 'pacientes') }}">
            <x-lucide-users class="size-5 shrink-0" aria-hidden="true" />
            <span class="flex-1">{{ __('Pacientes activos') }}</span>
        </a>
        <span class="flex min-h-11 items-center gap-3 rounded-lg px-3 text-[15px] text-white/75">
            <x-lucide-bell-ring class="size-5 shrink-0" aria-hidden="true" />
            <span class="flex-1">{{ __('Alertas críticas') }}</span>
            @if ($alertasPendientes > 0)
                <span class="tnum min-w-6 rounded-full bg-critico px-2 py-0.5 text-center text-xs font-bold text-white">{{ $alertasPendientes }}</span>
            @endif
        </span>
    </nav>

    <div class="mt-auto border-t border-white/10 pt-4">
        <p class="px-2 text-sm font-semibold">{{ auth()->user()->name }}</p>
        <p class="px-2 text-xs text-white/60">{{ auth()->user()->centro?->nombre ?? auth()->user()->rol->etiqueta() }}</p>
        <form method="POST" action="{{ route('clinico.logout') }}" class="mt-3">
            @csrf
            <button type="submit" class="flex min-h-10 w-full items-center gap-2 rounded-lg px-2 text-sm text-white/75 hover:bg-white/8 hover:text-white">
                <x-lucide-log-out class="size-4" aria-hidden="true" />{{ __('Cerrar sesión') }}
            </button>
        </form>
    </div>
</aside>

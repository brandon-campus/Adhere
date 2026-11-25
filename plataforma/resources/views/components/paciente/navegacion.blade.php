{{--
    Navegación principal (PRD §5.8): la pestaña activa se distingue por fondo, icono reforzado y
    etiqueta en negrita, no solo por color. Las pestañas aún no construidas no se muestran.
--}}
@props(['activa'])

@php
    $pestanas = collect([
        ['id' => 'inicio', 'ruta' => 'paciente.inicio', 'texto' => __('Inicio'), 'icono' => 'house'],
        ['id' => 'asistente', 'ruta' => 'paciente.asistente', 'texto' => __('Asistente'), 'icono' => 'message-circle'],
        ['id' => 'tratamiento', 'ruta' => 'paciente.tratamiento', 'texto' => __('Tratamiento'), 'icono' => 'pill'],
        ['id' => 'enfermedad', 'ruta' => 'paciente.enfermedad', 'texto' => __('Enfermedad'), 'icono' => 'book-open'],
        ['id' => 'perfil', 'ruta' => 'paciente.perfil', 'texto' => __('Perfil'), 'icono' => 'user-round'],
    ])->filter(fn (array $p): bool => \Illuminate\Support\Facades\Route::has($p['ruta']));
    $paciente = auth('paciente')->user();
@endphp

{{-- Móvil y tablet: barra inferior --}}
<nav aria-label="{{ __('Navegación principal') }}" class="fixed inset-x-0 bottom-0 z-30 mx-auto max-w-md border-t border-borde bg-white pb-[env(safe-area-inset-bottom)] md:max-w-2xl md:rounded-t-2xl md:border-x lg:hidden">
    <ul class="grid" style="grid-template-columns: repeat({{ $pestanas->count() }}, minmax(0, 1fr))">
        @foreach ($pestanas as $p)
            @php $on = $p['id'] === $activa; @endphp
            <li>
                <a href="{{ route($p['ruta']) }}" wire:navigate @if ($on) aria-current="page" @endif
                   class="flex min-h-16 flex-col items-center justify-center gap-1 px-0.5 py-2 text-center {{ $on ? 'text-navy' : 'text-muted' }}">
                    <span class="flex h-8 w-12 items-center justify-center rounded-full {{ $on ? 'bg-salud' : '' }}">
                        <x-dynamic-component :component="'lucide-'.$p['icono']" class="size-5 solo-completa {{ $on ? 'fill-navy/15 stroke-[2.4]' : '' }}" aria-hidden="true" />
                        <x-dynamic-component :component="'lucide-'.$p['icono']" class="size-6 solo-simple {{ $on ? 'fill-navy/15 stroke-[2.4]' : '' }}" aria-hidden="true" />
                    </span>
                    {{-- Tamaño en px: la etiqueta no escala con la letra del usuario para no desbordar las pestañas. --}}
                    <span class="leading-none tracking-tight {{ $on ? 'font-bold' : 'font-medium' }} text-[11px] solo-completa md:text-[13px]">{{ $p['texto'] }}</span>
                    <span class="leading-none tracking-tight {{ $on ? 'font-bold' : 'font-semibold' }} text-[13px] solo-simple md:text-[15px]">{{ $p['texto'] }}</span>
                    @if ($on)<span class="sr-only">({{ __('pantalla actual') }})</span>@endif
                </a>
            </li>
        @endforeach
    </ul>
</nav>

{{-- Escritorio: barra lateral --}}
<nav aria-label="{{ __('Navegación principal') }}" class="fixed inset-y-0 left-0 z-30 hidden w-64 flex-col bg-navy px-4 py-6 text-white lg:flex">
    <a href="{{ route('paciente.inicio') }}" wire:navigate class="mb-8 flex items-center gap-3 px-2">
        <img src="{{ asset('icono.svg') }}" alt="" class="size-10 rounded-xl ring-1 ring-white/15">
        <span>
            <span class="block font-display text-xl leading-tight font-bold">Adhere</span>
            <span class="block text-xs text-white/60">by {{ config('adhere.autora') }}</span>
        </span>
    </a>
    <ul class="space-y-1">
        @foreach ($pestanas as $p)
            @php $on = $p['id'] === $activa; @endphp
            <li>
                <a href="{{ route($p['ruta']) }}" wire:navigate @if ($on) aria-current="page" @endif
                   class="flex min-h-12 items-center gap-3 rounded-xl px-3 transition {{ $on ? 'bg-salud font-bold text-navy' : 'font-medium text-white/80 hover:bg-white/10 hover:text-white' }}">
                    <x-dynamic-component :component="'lucide-'.$p['icono']" class="size-5 shrink-0 {{ $on ? 'fill-navy/15 stroke-[2.4]' : '' }}" aria-hidden="true" />
                    <span>{{ $p['texto'] }}</span>
                    @if ($on)<span class="sr-only">({{ __('pantalla actual') }})</span>@endif
                </a>
            </li>
        @endforeach
    </ul>
    @if ($paciente)
        {{-- El nombre se lee del dispositivo (localStorage); el servidor solo conoce el código. --}}
        <div class="mt-auto flex items-center gap-3 rounded-xl bg-white/8 px-3 py-3"
             x-data="{ nombre: (() => { try { return localStorage.getItem('adhere.nombre') || '' } catch (e) { return '' } })() }">
            <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-salud font-display font-bold text-navy" aria-hidden="true" x-text="(nombre || 'A').charAt(0).toUpperCase()">A</span>
            <span class="min-w-0">
                <span class="block truncate font-semibold" x-show="nombre" x-text="nombre"></span>
                <span class="codigo-paciente block text-sm text-white/70">{{ $paciente->codigo }}</span>
            </span>
        </div>
        <form method="POST" action="{{ route('paciente.logout') }}" class="mt-2" x-data
              @submit="confirm(@js(__('¿Cerrar sesión? Para volver a entrar necesitarás tu código y tu PIN.'))) || $event.preventDefault()">
            @csrf
            <button type="submit" class="flex min-h-11 w-full items-center gap-3 rounded-xl px-3 font-medium text-white/80 hover:bg-white/10 hover:text-white">
                <x-lucide-log-out class="size-5 shrink-0" aria-hidden="true" />{{ __('Cerrar sesión') }}
            </button>
        </form>
    @endif
</nav>

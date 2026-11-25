<x-layouts.paciente :titulo="__('Bienvenida')">
    <div class="flex flex-col items-center pt-6 text-center">
        <img src="{{ asset('icono.svg') }}" alt="" class="size-20 rounded-2xl">
        <h1 class="mt-4 text-3xl font-bold">Adhere</h1>
        <p class="mt-2 max-w-72 text-muted">{{ __('Entiende tu tratamiento y resuelve tus dudas para mejorar tu salud') }}</p>
    </div>

    <ul class="mt-10 space-y-3">
        @foreach ([
            ['pill', __('Registramos las tomas de tu medicación')],
            ['circle-help', __('Te ayudamos a resolver tus dudas')],
            ['book-open', __('Te explicamos tu enfermedad y tu tratamiento')],
        ] as [$icono, $texto])
            <li class="card flex items-center gap-4 p-4">
                <span class="flex size-11 shrink-0 items-center justify-center rounded-full bg-salud-50 text-salud-600">
                    <x-dynamic-component :component="'lucide-'.$icono" class="size-5" aria-hidden="true" />
                </span>
                <span class="font-semibold text-navy">{{ $texto }}</span>
            </li>
        @endforeach
    </ul>

    <div class="mt-auto pt-10 text-center">
        <a href="{{ route('paciente.aviso-legal') }}" class="btn-primario w-full">{{ __('Siguiente') }}</a>
        <p class="mt-3 text-muted">
            {{ __('¿Ya tienes cuenta?') }} <a href="{{ route('paciente.login') }}" class="btn-texto">{{ __('Iniciar sesión') }}</a>
        </p>
    </div>
</x-layouts.paciente>

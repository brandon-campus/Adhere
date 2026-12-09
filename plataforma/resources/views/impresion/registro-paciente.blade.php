<x-layouts.impresion :titulo="__('Tu código de Adhere')">
    {{-- Sin datos de salud: ni enfermedad ni medicación. El nombre lo escribe a mano el profesional si quiere. --}}
    <h1>{{ __('Tu código para usar Adhere') }}</h1>
    <p class="intro">{{ __('Adhere te ayuda a seguir tu tratamiento desde el móvil.') }}</p>

    <p>{{ __('Nombre') }}: <span class="linea"></span></p>

    <div class="dato">
        <span class="etiqueta">{{ __('Tu código') }}</span>
        <span class="valor grande">{{ $paciente->codigo }}</span>
    </div>
    <div class="dato">
        <span class="etiqueta">{{ __('Enlace de la app') }}</span>
        <span class="valor">{{ route('paciente.bienvenida') }}</span>
    </div>

    <h2 style="margin: 20px 0 4px; font-size: 18px; color: #14284B;">{{ __('Cómo registrarte') }}</h2>
    <ol>
        @foreach (\App\Support\MensajeRegistroPaciente::pasos($paciente) as $paso)
            <li>{{ $paso }}</li>
        @endforeach
    </ol>

    <p class="aviso">{{ __('Si cambias de móvil, entra con «Iniciar sesión» usando este código y tu PIN.') }}</p>
</x-layouts.impresion>

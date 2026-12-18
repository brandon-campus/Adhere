<x-layouts.paciente :titulo="__('Política de privacidad')">
    <h1 class="text-2xl font-bold">{{ __('Hemos actualizado la política de privacidad') }}</h1>
    <p class="mt-2">{{ __('Léela y acéptala para seguir usando Adhere.') }}</p>

    <x-paciente.consentimiento :$politica :accion="route('paciente.privacidad.update')" :boton="__('Aceptar y continuar')" />

    <x-paciente.hoja-informacion class="mt-3" />

    {{-- Quien no acepta puede salir o pedir que se borren sus datos. --}}
    <details class="group mt-4 rounded-xl border border-borde bg-white">
        <summary class="flex min-h-14 cursor-pointer list-none items-center gap-3 px-4 font-semibold text-navy">
            <span class="flex-1">{{ __('No quiero aceptarla') }}</span><x-lucide-chevron-down class="size-5 transition group-open:rotate-180" aria-hidden="true" />
        </summary>
        <div class="space-y-3 border-t border-borde px-4 py-4">
            <p>{{ __('Sin aceptarla no puedes usar la aplicación. Tu atención sanitaria no cambia.') }}</p>
            @if ($eliminacionSolicitada)
                <p class="font-medium text-ok">{{ __('Solicitud enviada el :fecha.', ['fecha' => $eliminacionSolicitada->format('d/m/Y')]) }}</p>
            @else
                <form method="POST" action="{{ route('paciente.perfil.eliminacion') }}" x-data @submit.prevent="$dispatch('confirmar', { form: $el, titulo: @js(__('¿Solicitar la eliminación?')), texto: @js(__('¿Seguro? Tu profesional sanitario dejará de ver tus registros.')), boton: @js(__('Sí, solicitar')) })">
                    @csrf
                    <button type="submit" class="btn w-full border border-critico text-critico">{{ __('Solicitar eliminación') }}</button>
                </form>
            @endif
            <form method="POST" action="{{ route('paciente.logout') }}">
                @csrf
                <button type="submit" class="btn-secundario w-full">{{ __('Cerrar sesión') }}</button>
            </form>
        </div>
    </details>
</x-layouts.paciente>

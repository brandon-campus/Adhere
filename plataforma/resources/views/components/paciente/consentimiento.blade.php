{{--
    Política de privacidad con lectura completa obligada: la casilla, siempre desmarcada al entrar,
    se habilita al llegar al final del texto.
--}}
@props(['politica', 'accion', 'boton'])

<div class="flex flex-1 flex-col" x-data="{
        leida: false,
        acepto: false,
        comprobar() {
            const caja = this.$refs.texto;
            // Se da por leída al llegar al final; si el texto cabe entero, lo está desde el principio.
            if (caja.scrollHeight - caja.scrollTop - caja.clientHeight < 12) { this.leida = true }
        },
    }" x-init="$nextTick(() => requestAnimationFrame(() => comprobar()))" @resize.window="comprobar()">
    <section x-ref="texto" @scroll="comprobar()" class="card mt-4 max-h-[50dvh] overflow-y-auto p-5 md:max-h-96" tabindex="0" aria-label="{{ __('Texto de la política de privacidad') }}">
        <x-paciente.documento-legal :documento="$politica" />
        {{-- Enfocable: quien navega con teclado o lector de pantalla también llega al final. --}}
        <p class="mt-4 text-sm text-muted" tabindex="0" @focus="leida = true">{{ __('Versión') }} {{ $politica->version }} · {{ __('Fin del texto') }}</p>
    </section>

    <form method="POST" action="{{ $accion }}" class="mt-4 flex flex-1 flex-col">
        @csrf
        <input type="hidden" name="politica_id" value="{{ $politica->id }}">
        <p id="ayuda-lectura" x-show="!leida" class="mb-2 flex items-center gap-2 text-sm text-muted">
            <x-lucide-arrow-down class="size-4 shrink-0" aria-hidden="true" />{{ __('Desliza hasta el final del texto para poder aceptar.') }}
        </p>
        <label class="flex items-start gap-3 rounded-xl border-2 p-4 transition" :class="[acepto ? 'border-navy bg-navy-50' : 'border-borde bg-white', leida ? 'cursor-pointer' : 'cursor-not-allowed opacity-60']">
            <input type="checkbox" name="acepto" value="1" x-model="acepto" :disabled="!leida" autocomplete="off" aria-describedby="ayuda-lectura" class="mt-0.5 size-6 shrink-0 accent-navy">
            <span class="font-semibold text-navy">{{ __('He leído la política de privacidad de Adhere y otorgo mi consentimiento explícito para el tratamiento de mis datos conforme a lo indicado.') }}</span>
        </label>
        @if ($errors->any())
            <p class="campo-error" role="alert">{{ $errors->first() }}</p>
        @endif

        <div class="mt-auto pt-6">
            <button type="submit" class="btn-primario w-full" :disabled="!acepto">{{ $boton }}</button>
        </div>
    </form>
</div>

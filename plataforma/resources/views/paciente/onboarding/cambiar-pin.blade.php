<x-layouts.paciente :titulo="__('Elige un PIN nuevo')">
    <h1 class="text-2xl font-bold">{{ __('Elige un PIN nuevo') }}</h1>
    <p class="mt-1 text-muted">{{ __('Has entrado con un PIN temporal. Elige uno que solo conozcas tú: lo necesitarás junto a tu código si cambias de móvil.') }}</p>

    <form method="POST" action="{{ route('paciente.pin.update') }}" class="mt-6 space-y-6" novalidate>
        @csrf
        @method('PUT')
        <fieldset>
            <legend class="campo-label">{{ __('PIN de 4 números') }}</legend>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label for="pin" class="sr-only">{{ __('PIN') }}</label>
                    <input id="pin" name="pin" type="password" inputmode="numeric" maxlength="4" autocomplete="new-password" placeholder="{{ __('PIN') }}"
                           class="campo tnum text-center text-xl tracking-[0.5em]" required @error('pin') aria-invalid="true" aria-describedby="pin-error" @enderror>
                </div>
                <div>
                    <label for="pin_confirmation" class="sr-only">{{ __('Repite el PIN') }}</label>
                    <input id="pin_confirmation" name="pin_confirmation" type="password" inputmode="numeric" maxlength="4" autocomplete="new-password" placeholder="{{ __('Repetir') }}"
                           class="campo tnum text-center text-xl tracking-[0.5em]" required>
                </div>
            </div>
            @error('pin')
                <p id="pin-error" class="campo-error" role="alert">{{ $message }}</p>
            @enderror
        </fieldset>
        <button type="submit" class="btn-primario w-full">{{ __('Guardar PIN') }}</button>
    </form>
</x-layouts.paciente>

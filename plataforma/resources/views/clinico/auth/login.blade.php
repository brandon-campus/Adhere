<x-layouts.acceso :titulo="__('Acceso profesional')">
    <form method="POST" action="{{ route('clinico.login.store') }}" class="mt-6 space-y-5" novalidate>
        @csrf

        <div>
            <label for="email" class="campo-label text-sm">{{ __('Correo electrónico') }}</label>
            <input id="email" name="email" type="email" class="campo" value="{{ old('email') }}"
                   autocomplete="username" required autofocus
                   @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
            @error('email')
                <p id="email-error" class="campo-error" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <div x-data="{ ver: false }">
            <label for="password" class="campo-label text-sm">{{ __('Contraseña') }}</label>
            <div class="relative">
                <input id="password" name="password" :type="ver ? 'text' : 'password'" type="password" class="campo pr-12"
                       autocomplete="current-password" required>
                <button type="button" class="absolute inset-y-0 right-1 flex w-11 items-center justify-center text-muted"
                        @click="ver = !ver" :aria-label="ver ? @js(__('Ocultar contraseña')) : @js(__('Mostrar contraseña'))"
                        aria-label="{{ __('Mostrar contraseña') }}">
                    <x-lucide-eye class="size-5" x-show="!ver" aria-hidden="true" />
                    <x-lucide-eye-off class="size-5" x-show="ver" x-cloak aria-hidden="true" />
                </button>
            </div>
            @error('password')
                <p class="campo-error" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <button type="submit" class="btn-primario w-full">{{ __('Entrar') }}</button>
    </form>

    <p class="mt-6 text-sm text-muted">{{ __('¿Olvidaste tu contraseña? Pide al equipo de Adhere que la restablezca.') }}</p>
</x-layouts.acceso>

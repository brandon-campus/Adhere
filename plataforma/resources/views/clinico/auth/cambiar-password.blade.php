<x-layouts.acceso :titulo="__('Cambia tu contraseña')">
    <p class="mt-2 text-muted">{{ __('Por seguridad, cambia la contraseña temporal antes de continuar.') }}</p>

    <form method="POST" action="{{ route('clinico.password.update') }}" class="mt-6 space-y-5" novalidate>
        @csrf
        @method('PUT')

        <div>
            <label for="password_actual" class="campo-label text-sm">{{ __('Contraseña actual') }}</label>
            <input id="password_actual" name="password_actual" type="password" class="campo" autocomplete="current-password" required>
            @error('password_actual')
                <p class="campo-error" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password" class="campo-label text-sm">{{ __('Contraseña nueva') }}</label>
            <span id="password-ayuda" class="campo-ayuda">{{ __('Mínimo 12 caracteres, con letras y números.') }}</span>
            <input id="password" name="password" type="password" class="campo" autocomplete="new-password" aria-describedby="password-ayuda" required>
            @error('password')
                <p class="campo-error" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password_confirmation" class="campo-label text-sm">{{ __('Repite la contraseña nueva') }}</label>
            <input id="password_confirmation" name="password_confirmation" type="password" class="campo" autocomplete="new-password" required>
        </div>

        <button type="submit" class="btn-primario w-full">{{ __('Guardar contraseña') }}</button>
    </form>

    <form method="POST" action="{{ route('clinico.logout') }}" class="mt-4 text-center">
        @csrf
        <button type="submit" class="btn-texto text-sm">{{ __('Cerrar sesión') }}</button>
    </form>
</x-layouts.acceso>

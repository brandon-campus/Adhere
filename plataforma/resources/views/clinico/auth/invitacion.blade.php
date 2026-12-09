<x-layouts.acceso :titulo="__('Crea tu contraseña')">
    @if (! $valido)
        <div class="mt-6 flex gap-3 rounded-lg border border-mejorable/40 bg-mejorable-50 p-4" role="alert">
            <x-lucide-link-2-off class="mt-0.5 size-5 shrink-0 text-[#A15C00]" aria-hidden="true" />
            <p>{{ __('El enlace no es válido o ha caducado. Pide una invitación nueva al administrador.') }}</p>
        </div>
        <a href="{{ route('clinico.login') }}" class="btn-secundario mt-6 w-full">{{ __('Ir al acceso') }}</a>
    @else
        <p class="mt-2 text-muted">{{ __('Tu usuario es :email. Elige una contraseña de al menos 12 caracteres con letras y números.', ['email' => $email]) }}</p>

        <form method="POST" action="{{ route('clinico.invitacion.store') }}" class="mt-6 space-y-5" novalidate>
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <input type="hidden" name="email" value="{{ $email }}">
            <input type="text" name="username" value="{{ $email }}" autocomplete="username" class="hidden" aria-hidden="true" tabindex="-1">

            <div>
                <label for="password" class="campo-label text-sm">{{ __('Nueva contraseña') }}</label>
                <input id="password" name="password" type="password" class="campo" autocomplete="new-password" required autofocus
                       @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
                @error('password')
                    <p id="password-error" class="campo-error" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password_confirmation" class="campo-label text-sm">{{ __('Repite la contraseña') }}</label>
                <input id="password_confirmation" name="password_confirmation" type="password" class="campo" autocomplete="new-password" required>
            </div>

            <button type="submit" class="btn-primario w-full">{{ __('Crear contraseña') }}</button>
        </form>
    @endif
</x-layouts.acceso>

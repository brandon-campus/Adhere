<x-layouts.paciente :titulo="__('Iniciar sesión')">
    <a href="{{ route('paciente.bienvenida') }}" class="btn-texto -ml-2 self-start"><x-lucide-arrow-left class="size-5" aria-hidden="true" />{{ __('Atrás') }}</a>
    <h1 class="mt-2 text-2xl font-bold">{{ __('Iniciar sesión') }}</h1>
    <p class="mt-1 text-muted">{{ __('Para usar Adhere en otro móvil.') }}</p>

    <form method="POST" action="{{ route('paciente.login.store') }}" class="mt-6 space-y-6" novalidate>
        @csrf
        <div>
            <label for="codigo" class="campo-label">{{ __('Código del paciente') }}</label>
            <input id="codigo" name="codigo" class="campo codigo-paciente" value="{{ old('codigo') }}" autocomplete="username"
                   autocapitalize="characters" spellcheck="false" placeholder="PAC-TGN-001" required
                   @error('codigo') aria-invalid="true" aria-describedby="codigo-error" @enderror>
        </div>
        <div>
            <label for="pin" class="campo-label">{{ __('PIN') }}</label>
            <input id="pin" name="pin" type="password" inputmode="numeric" maxlength="4" autocomplete="current-password" required
                   class="campo tnum text-center text-xl tracking-[0.5em]">
        </div>
        @error('codigo')
            <p id="codigo-error" class="campo-error" role="alert">{{ $message }}</p>
        @enderror
        @error('pin')
            <p class="campo-error" role="alert">{{ $message }}</p>
        @enderror
        <button type="submit" class="btn-primario w-full">{{ __('Entrar') }}</button>
    </form>

    <div class="mt-8 rounded-card border border-borde bg-white p-4 text-muted">
        <p>{{ __('¿No recuerdas el PIN? Pide a tu profesional sanitario que lo restablezca: te dará un PIN temporal para entrar y luego elegirás uno nuevo.') }}</p>
        <p class="mt-2">{{ __('Tu nombre no se recupera, porque solo se guardaba en el móvil anterior. Podrás escribirlo de nuevo en Mi perfil.') }}</p>
    </div>
</x-layouts.paciente>

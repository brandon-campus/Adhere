@props(['activa' => null])

@php
    $enlace = fn (bool $activo): string => $activo
        ? 'bg-white/12 font-semibold text-white'
        : 'text-white/75 hover:bg-white/8 hover:text-white';
@endphp

<aside class="fixed inset-y-0 left-0 z-30 flex w-64 flex-col bg-[#0D253F] px-4 py-6 text-white">
    <a href="{{ route('clinico.pacientes.index') }}" class="mb-8 flex items-center gap-3 px-2">
        <img src="{{ asset('icono.svg') }}" alt="" class="size-10 rounded-xl ring-1 ring-white/15">
        <span>
            <span class="block font-display text-lg leading-tight font-bold">Adhere</span>
            <span class="block text-xs tracking-wide text-white/60 uppercase">{{ __('Panel clínico') }}</span>
        </span>
    </a>

    @can('create', \App\Models\Paciente::class)
        @php $errorCodigo = $errors->first('codigo'); @endphp
        <div x-data="nuevoPaciente(@js(['urlCodigo' => route('clinico.pacientes.codigo'), 'abierto' => (bool) $errorCodigo, 'codigo' => null]))"
             @if ($errorCodigo) x-init="generar()" @endif class="mb-6">
            <button type="button" @click="abrir()"
                    class="flex min-h-12 w-full items-center justify-center gap-2 rounded-xl bg-salud px-4 text-[15px] font-bold text-navy shadow-card transition hover:brightness-95">
                <x-lucide-plus class="size-5 stroke-[2.5]" aria-hidden="true" />{{ __('Añadir paciente') }}
            </button>

            {{-- Ventana "Nuevo paciente" --}}
            <template x-teleport="body">
                <div x-show="abierto" x-cloak @keydown.escape.window="cerrar()">
                    <div class="fixed inset-0 z-40 bg-navy/50" @click="cerrar()"></div>
                    <div class="pointer-events-none fixed inset-0 z-50 flex items-center justify-center p-6">
                        <form method="POST" action="{{ route('clinico.pacientes.store') }}" @submit="guardarNombre($event)"
                              class="pointer-events-auto w-full max-w-lg rounded-[1.5rem] bg-white p-8 text-texto shadow-flotante"
                              role="dialog" aria-modal="true" aria-labelledby="t-nuevo-paciente" aria-describedby="d-nuevo-paciente" x-trap.noscroll="abierto">
                            @csrf
                            <div class="flex items-start justify-between gap-4">
                                <h2 id="t-nuevo-paciente" class="font-display text-2xl font-bold text-[#0B1220]">{{ __('Nuevo paciente') }}</h2>
                                <button type="button" @click="cerrar()" class="-mt-1 -mr-2 flex size-10 items-center justify-center rounded-full text-[#64748B] hover:bg-fondo hover:text-navy" aria-label="{{ __('Cerrar') }}">
                                    <x-lucide-x class="size-5" aria-hidden="true" />
                                </button>
                            </div>
                            <p id="d-nuevo-paciente" class="mt-1.5 text-[15px] text-[#475569]">{{ __('El código se guarda en el servidor. El nombre real se guarda solo en este navegador.') }}</p>

                            <label for="nuevo-codigo" class="mt-6 block text-sm font-bold tracking-[0.06em] text-[#475569] uppercase">{{ __('Código') }}</label>
                            <div class="mt-2 flex gap-2">
                                <input id="nuevo-codigo" name="codigo" x-model="codigo" readonly required
                                       class="campo bg-[#F0F4F9] font-mono text-lg font-bold tracking-wide text-[#0B1220]"
                                       @if ($errorCodigo) aria-invalid="true" aria-describedby="error-codigo" @endif>
                                <button type="button" @click="generar()" :disabled="cargando"
                                        class="flex size-12 shrink-0 items-center justify-center rounded-lg border border-[#D0DBE5] text-navy transition hover:bg-fondo disabled:opacity-50"
                                        aria-label="{{ __('Generar otro código') }}" title="{{ __('Generar otro código') }}">
                                    <x-lucide-refresh-cw class="size-5" ::class="cargando && 'animate-spin'" aria-hidden="true" />
                                </button>
                            </div>
                            @if ($errorCodigo)
                                <p id="error-codigo" class="campo-error">{{ $errorCodigo }}</p>
                            @endif
                            <p x-show="error" x-cloak class="campo-error" role="alert">{{ __('No se pudo generar el código. Inténtalo de nuevo.') }}</p>

                            <label for="nuevo-nombre" class="mt-5 block text-sm font-bold tracking-[0.06em] text-[#475569] uppercase">{{ __('Nombre real') }}</label>
                            {{-- Sin atributo name: el nombre no forma parte del envío. --}}
                            <input id="nuevo-nombre" x-model="nombre" autocomplete="off" maxlength="80"
                                   class="campo mt-2" placeholder="{{ __('Solo visible en este dispositivo') }}" aria-describedby="ayuda-nombre">
                            <p id="ayuda-nombre" class="mt-1.5 text-sm text-[#64748B]">{{ __('Se guarda en el almacenamiento local de este navegador. Nunca se envía al servidor.') }}</p>

                            <fieldset class="mt-5">
                                <legend class="block text-sm font-bold tracking-[0.06em] text-[#475569] uppercase">{{ __('¿Quién carga el tratamiento?') }}</legend>
                                <div class="mt-2 grid gap-2 sm:grid-cols-2">
                                    @foreach (['medico' => [__('Lo indico yo ahora'), __('Enfermedades, medicamentos y horarios. El paciente lo confirma al registrarse.')], 'paciente' => [__('El paciente, al registrarse'), __('Solo se genera el código.')]] as $valor => [$titulo, $detalle])
                                        <label class="flex cursor-pointer flex-col gap-0.5 rounded-xl border-2 border-borde p-3.5 transition has-checked:border-navy has-checked:bg-navy-50 has-focus-visible:outline-3 has-focus-visible:outline-navy">
                                            <input type="radio" name="carga" value="{{ $valor }}" class="sr-only" @checked(old('carga', 'medico') === $valor)>
                                            <span class="font-semibold text-navy">{{ $titulo }}</span>
                                            <span class="text-sm text-[#64748B]">{{ $detalle }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </fieldset>

                            <div class="mt-8 flex justify-end gap-3">
                                <button type="button" class="btn-secundario" @click="cerrar()">{{ __('Cancelar') }}</button>
                                <button type="submit" class="btn bg-salud font-bold text-navy hover:brightness-95 disabled:opacity-50" :disabled="!codigo || cargando">
                                    <x-lucide-check class="size-5 stroke-[2.5]" aria-hidden="true" />{{ __('Confirmar') }}
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </template>
        </div>
    @endcan

    <nav aria-label="{{ __('Panel clínico') }}" class="space-y-1">
        <a href="{{ route('clinico.pacientes.index') }}" @if ($activa === 'pacientes') aria-current="page" @endif
           class="flex min-h-11 items-center gap-3 rounded-lg px-3 text-[15px] transition {{ $enlace($activa === 'pacientes') }}">
            <x-lucide-users class="size-5 shrink-0" aria-hidden="true" />
            <span class="flex-1">{{ __('Pacientes activos') }}</span>
        </a>
        <a href="{{ route('clinico.alertas.index') }}" @if ($activa === 'alertas') aria-current="page" @endif
           class="flex min-h-11 items-center gap-3 rounded-lg px-3 text-[15px] transition {{ $enlace($activa === 'alertas') }}">
            <x-lucide-bell-ring class="size-5 shrink-0" aria-hidden="true" />
            <span class="flex-1">{{ __('Alertas críticas') }}</span>
            @if ($alertasPendientes > 0)
                <span class="tnum min-w-6 rounded-full bg-critico px-2 py-0.5 text-center text-xs font-bold text-white">
                    {{ $alertasPendientes }}<span class="sr-only"> {{ __('sin revisar') }}</span>
                </span>
            @endif
        </a>
    </nav>

    <div class="mt-auto border-t border-white/10 pt-4">
        <p class="px-2 text-sm font-semibold">{{ auth()->user()->name }}</p>
        <p class="px-2 text-xs text-white/60">{{ auth()->user()->centro?->nombre ?? auth()->user()->rol->etiqueta() }}</p>
        <form method="POST" action="{{ route('clinico.logout') }}" class="mt-3">
            @csrf
            <button type="submit" class="flex min-h-10 w-full items-center gap-2 rounded-lg px-2 text-sm text-white/75 hover:bg-white/8 hover:text-white">
                <x-lucide-log-out class="size-4" aria-hidden="true" />{{ __('Cerrar sesión') }}
            </button>
        </form>
    </div>
</aside>

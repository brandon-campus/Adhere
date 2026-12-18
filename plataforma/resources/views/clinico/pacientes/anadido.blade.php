<x-layouts.clinico :titulo="$actualizado ? __('Tratamiento guardado') : __('Paciente añadido')" activa="pacientes">
    <div class="mx-auto max-w-3xl space-y-6">
        <a href="{{ route('clinico.pacientes.index') }}" class="inline-flex min-h-11 items-center gap-2 font-semibold text-navy hover:underline">
            <x-lucide-arrow-left class="size-5" aria-hidden="true" />{{ __('Volver a pacientes') }}
        </a>

        <div class="rounded-[1.75rem] bg-white p-9 shadow-card">
            <div class="flex items-start gap-4" role="status">
                <span class="flex size-12 shrink-0 items-center justify-center rounded-full bg-ok-50 text-[#1E7A3F]"><x-lucide-check class="size-7" aria-hidden="true" /></span>
                <div>
                    <h1 class="font-display text-3xl leading-tight font-bold text-[#0B1220]">{{ $actualizado ? __('Tratamiento guardado') : __('Paciente añadido') }}</h1>
                    <p class="mt-1 text-[#475569]">{{ __('Entrégale sus credenciales para que se registre en la app desde su móvil.') }}</p>
                </div>
            </div>

            {{-- Credenciales: el nombre solo existe en este navegador; el PIN lo elige el paciente al registrarse. --}}
            <section aria-labelledby="t-credenciales" class="mt-8 rounded-2xl border border-borde p-6">
                <h2 id="t-credenciales" class="font-sans text-xl font-bold text-texto">{{ __('Credenciales de acceso') }}</h2>
                <dl class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div x-data="nombreLocal(@js($paciente->codigo))" x-show="nombre" x-cloak class="sm:col-span-2">
                        <dt class="text-sm font-semibold text-muted">{{ __('Nombre (solo en este navegador)') }}</dt>
                        <dd class="text-lg font-bold text-navy" x-text="nombre"></dd>
                    </div>
                    <div>
                        <dt class="text-sm font-semibold text-muted">{{ __('Código') }}</dt>
                        <dd class="font-mono text-3xl font-bold tracking-wide text-[#0B1220]">{{ $paciente->codigo }}</dd>
                    </div>
                    <div>
                        <dt class="text-sm font-semibold text-muted">{{ __('PIN') }}</dt>
                        <dd class="text-texto">{{ __('Lo elige el paciente al registrarse.') }}</dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-sm font-semibold text-muted">{{ __('Enlace de la app') }}</dt>
                        <dd class="break-all text-texto">{{ route('paciente.bienvenida') }}</dd>
                    </div>
                </dl>
                <x-clinico.entrega-codigo :paciente="$paciente" class="mt-6" />
            </section>

            <section aria-labelledby="t-tratamiento" class="mt-8 space-y-6"
                     x-data="tratamientoIndicado({ farmacos: [], iniciales: @js($iniciales), enfermedades: @js($enfermedadesPaciente) })">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 id="t-tratamiento" class="font-sans text-xl font-bold text-texto">{{ __('Resumen del tratamiento') }}</h2>
                    <a href="{{ route('clinico.pacientes.tratamiento.edit', $paciente) }}" class="btn-texto text-sm">
                        <x-lucide-pencil class="size-4" aria-hidden="true" />{{ $iniciales->isEmpty() ? __('Indicar tratamiento') : __('Editar tratamiento indicado') }}
                    </a>
                </div>
                <x-tratamientos.tarjetas :enfermedades="$enfermedades" :vacio="__('Sin medicamentos: el paciente los añadirá al registrarse.')" />
            </section>

            <div class="mt-8 flex flex-wrap justify-end gap-3 border-t border-borde pt-6">
                <a href="{{ route('clinico.pacientes.show', $paciente) }}" class="btn-secundario">{{ __('Ver ficha') }}</a>
                <a href="{{ route('clinico.pacientes.index') }}" class="btn-primario">{{ __('Ir a pacientes') }}</a>
            </div>
        </div>
    </div>
</x-layouts.clinico>

<x-layouts.paciente :titulo="__('Configuración')">
    @php
        $avisos = [
            'toma' => [__('En cada toma'), __('Un aviso a la hora de cada medicamento.')],
            'diaria' => [__('Una vez al día'), __('Un solo aviso por la noche para registrar todas las tomas del día.')],
            'semanal' => [__('Una vez a la semana'), __('Un recordatorio semanal.')],
        ];
        $iniciales = old('tratamientos') ?? $precarga->map(fn ($t) => [
            'farmaco_id' => $t->farmaco_id, 'cantidad' => (float) $t->cantidad, 'unidad' => $t->unidad,
            ...($t->pauta_propuesta ?? []),
        ])->all();
        // La dosis la indica el profesional: solo se muestra, no se envía en el formulario.
        $dosisIndicadas = $precarga->mapWithKeys(fn ($t) => [$t->farmaco_id => $t->concentracionVigente()]);
        $iniciales = collect($iniciales)->map(fn ($t) => [...$t, 'concentracion' => $dosisIndicadas->get((int) ($t['farmaco_id'] ?? 0))])->values()->all();
    @endphp

    <div class="grid grid-cols-2 gap-2" aria-hidden="true">
        <span class="h-1.5 rounded-full bg-navy"></span><span class="h-1.5 rounded-full bg-navy"></span>
    </div>
    <h1 class="mt-5 text-2xl font-bold">{{ __('Configuración') }}</h1>
    <p class="text-muted">{{ __('Paso 2 de 2') }}</p>

    <form method="POST" action="{{ route('paciente.registro.configuracion.store') }}" class="mt-6 space-y-8" novalidate
          x-data="configuracionRegistro({
              farmacos: @js($farmacos),
              iniciales: @js($iniciales),
              enfermedades: @js($enfermedadesPaciente),
              letra: @js((int) old('tamano_letra', 16)),
              aviso: @js(old('tipo_notificacion', 'toma')),
              suplementos: @js(collect(old('suplementos'))->filter()->values()),
          })">
        @csrf

        {{-- Tamaño de letra con vista previa en vivo --}}
        <fieldset>
            <legend class="campo-label">{{ __('Tamaño de letra') }}</legend>
            <input type="hidden" name="tamano_letra" :value="letra">
            <div class="card p-4">
                <div class="flex items-center justify-between gap-3">
                    <button type="button" class="btn-secundario size-12 px-0" @click="cambiarLetra(-2)" :disabled="letra <= 14" aria-label="{{ __('Reducir letra') }}"><x-lucide-minus class="size-5" aria-hidden="true" /></button>
                    <span class="tnum font-semibold text-navy" aria-live="polite"><span x-text="letra"></span> px</span>
                    <button type="button" class="btn-secundario size-12 px-0" @click="cambiarLetra(2)" :disabled="letra >= 26" aria-label="{{ __('Aumentar letra') }}"><x-lucide-plus class="size-5" aria-hidden="true" /></button>
                </div>
                <p class="mt-4 rounded-lg bg-fondo p-3">{{ __('Ejemplo: tomar 1 comprimido de Enalapril a las 08:00.') }}</p>
            </div>
        </fieldset>

        {{-- Avisos [A CONFIRMAR significado de cada tipo] --}}
        <fieldset>
            <legend class="campo-label">{{ __('Avisos') }}</legend>
            <div class="space-y-2">
                @foreach ($avisos as $valor => [$titulo, $detalle])
                    <label class="opcion cursor-pointer has-checked:border-navy has-checked:bg-navy-50 has-focus-visible:outline-3 has-focus-visible:outline-navy">
                        <span><span class="block">{{ $titulo }}</span><span class="block text-sm font-normal text-muted">{{ $detalle }}</span></span>
                        <input type="radio" name="tipo_notificacion" value="{{ $valor }}" class="peer sr-only" x-model="aviso">
                        <span class="flex size-6 shrink-0 items-center justify-center rounded-full border-2 border-[#B8C2D0] peer-checked:border-navy peer-checked:[&>span]:block" aria-hidden="true">
                            <span class="hidden size-3 rounded-full bg-navy"></span>
                        </span>
                    </label>
                @endforeach
            </div>
        </fieldset>

        <x-tratamientos.editor :legend="__('Tus medicamentos')" requerido
            :ayuda="$precarga->isNotEmpty()
                ? __('Tu médico te ha indicado este tratamiento. Revisa que coincida con tus tomas habituales e indica las horas a las que lo tomas.')
                : __('Añade tus medicamentos')" />

        {{-- Suplementos: solo el nombre --}}
        <fieldset>
            <legend class="campo-label">{{ __('¿Tomas algún suplemento?') }}</legend>
            <div class="space-y-2">
                <template x-for="(s, i) in suplementos" :key="s.uid">
                    <div class="flex gap-2">
                        <input name="suplementos[]" :id="`suplemento-${s.uid}`" class="campo" x-model="s.nombre" maxlength="120" autocomplete="off" aria-label="{{ __('Nombre del suplemento') }}" placeholder="{{ __('Nombre del suplemento') }}">
                        <button type="button" class="btn-secundario size-12 shrink-0 px-0" @click="suplementos.splice(i, 1)" aria-label="{{ __('Quitar') }}"><x-lucide-x class="size-5" aria-hidden="true" /></button>
                    </div>
                </template>
            </div>
            <button type="button" class="btn-texto" x-show="suplementos.length < 10" @click="anadirSuplemento()"><x-lucide-plus class="size-4" aria-hidden="true" />{{ __('Añadir') }}</button>
        </fieldset>

        <div class="grid grid-cols-[auto_1fr] gap-3 pt-2">
            <a href="{{ route('paciente.registro.perfil') }}" class="btn-secundario"><x-lucide-arrow-left class="size-5" aria-hidden="true" />{{ __('Atrás') }}</a>
            <button type="submit" class="btn-primario">{{ __('Finalizar registro') }}</button>
        </div>
    </form>
</x-layouts.paciente>

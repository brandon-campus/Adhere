<x-layouts.paciente :titulo="__('Configuración')">
    @php
        $avisos = [
            'toma' => [__('En cada toma'), __('Un aviso a la hora de cada medicamento.')],
            'diaria' => [__('Una vez al día'), __('Un recordatorio con las tomas del día.')],
            'semanal' => [__('Una vez a la semana'), __('Un recordatorio semanal.')],
            'quincenal' => [__('Cada 15 días'), __('Un recordatorio cada dos semanas.')],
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
              vista: @js(old('vista', 'completa')),
              letra: @js((int) old('tamano_letra', 16)),
              aviso: @js(old('tipo_notificacion', 'toma')),
          })">
        @csrf

        {{-- Tipo de pantalla --}}
        <fieldset>
            <legend class="campo-label">{{ __('Tipo de pantalla') }} <span class="text-critico" aria-hidden="true">*</span></legend>
            <span class="campo-ayuda">{{ __('Puedes cambiarlo después en Ajustes.') }}</span>
            <div class="grid grid-cols-2 gap-3">
                @foreach (['simple' => ['square', __('Sencilla'), __('Letra grande y solo lo esencial.')], 'completa' => ['layout-grid', __('Completa'), __('Incluye gráficos, inventario y toda la información.')]] as $valor => [$icono, $titulo, $detalle])
                    <label class="opcion cursor-pointer flex-col items-start justify-start gap-1 py-4 has-checked:border-navy has-checked:bg-navy-50 has-focus-visible:outline-3 has-focus-visible:outline-navy">
                        <input type="radio" name="vista" value="{{ $valor }}" class="sr-only" x-model="vista" @change="elegirVista('{{ $valor }}')">
                        <x-dynamic-component :component="'lucide-'.$icono" class="size-5 text-navy" aria-hidden="true" />
                        <span class="text-base">{{ $titulo }}</span>
                        <span class="text-sm font-normal text-muted">{{ $detalle }}</span>
                    </label>
                @endforeach
            </div>
        </fieldset>

        {{-- Tamaño de letra con vista previa en vivo --}}
        <fieldset>
            <legend class="campo-label">{{ __('Tamaño de letra') }}</legend>
            <input type="hidden" name="tamano_letra" :value="letra">
            <div class="card p-4">
                <div class="flex items-center justify-between gap-3">
                    <button type="button" class="btn-secundario size-12 px-0" @click="cambiarLetra(-2)" :disabled="letra <= minLetra" aria-label="{{ __('Reducir letra') }}"><x-lucide-minus class="size-5" aria-hidden="true" /></button>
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

        @if ($precarga->isNotEmpty())
            <div class="flex gap-3 rounded-xl border border-navy/15 bg-navy-50 p-4" role="note">
                <x-lucide-stethoscope class="mt-0.5 size-6 shrink-0 text-navy" aria-hidden="true" />
                <p>
                    <span class="block font-bold text-navy">{{ __('Tu médico te ha indicado este tratamiento') }}</span>
                    <span class="block text-muted">{{ __('Revisa que coincida con lo que te explicaron. Si algo no coincide, cámbialo: tu médico verá el cambio.') }}</span>
                </p>
            </div>
        @endif

        <x-tratamientos.editor :legend="__('Tus medicamentos')" :ayuda="__('Añade al menos uno.')" requerido />

        <div class="grid grid-cols-[auto_1fr] gap-3 pt-2">
            <a href="{{ route('paciente.registro.perfil') }}" class="btn-secundario"><x-lucide-arrow-left class="size-5" aria-hidden="true" />{{ __('Atrás') }}</a>
            <button type="submit" class="btn-primario">{{ __('Finalizar registro') }}</button>
        </div>
    </form>
</x-layouts.paciente>

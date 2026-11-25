<x-layouts.paciente :titulo="__('Mi perfil')" pestana="perfil">
    @php
        $hojaInicial = match (true) {
            $errors->has('enfermedades') || $errors->has('farmaco_id') => 'datos',
            $errors->hasAny(['tipo_notificacion', 'idioma', 'vista', 'tamano_letra']) => 'ajustes',
            default => null,
        };
        $menu = [
            ['datos', __('Datos personales'), 'user-round'],
            ['ajustes', __('Ajustes'), 'settings'],
            ['privacidad', __('Privacidad y seguridad'), 'shield'],
            ['ayuda', __('Ayuda y soporte'), 'circle-help'],
        ];
        $avisos = ['toma' => __('En cada toma'), 'diaria' => __('Una vez al día'), 'semanal' => __('Una vez a la semana'), 'quincenal' => __('Cada 15 días')];
        $idiomas = ['es' => 'Español', 'ca' => 'Català', 'en' => 'English'];
    @endphp

    <div x-data="{
            hoja: @js($hojaInicial),
            nombre: (() => { try { return localStorage.getItem('adhere.nombre') || '' } catch (e) { return '' } })(),
            guardarNombre() { try { this.nombre.trim() ? localStorage.setItem('adhere.nombre', this.nombre.trim()) : localStorage.removeItem('adhere.nombre') } catch (e) {} },
         }" @keydown.escape.window="hoja = null">
        <header class="app-header">{{ __('Mi perfil') }}</header>

        <div class="space-y-4 px-5 pb-6 lg:grid lg:grid-cols-[20rem_minmax(0,1fr)] lg:items-start lg:gap-6 lg:space-y-0 lg:px-0">
            <section class="card flex flex-col items-center p-6 text-center">
                <span class="flex size-16 items-center justify-center rounded-full bg-salud font-display text-2xl font-bold text-navy" aria-hidden="true" x-text="(nombre || 'A').charAt(0).toUpperCase()">A</span>
                <h1 class="mt-3 text-xl font-bold" x-text="nombre || @js(__('Sin nombre'))">{{ __('Sin nombre') }}</h1>
                <p class="codigo-paciente mt-1 text-muted">{{ $paciente->codigo }}</p>
            </section>

            <nav class="card divide-y divide-borde overflow-hidden" aria-label="{{ __('Opciones del perfil') }}">
                @foreach ($menu as [$id, $texto, $icono])
                    <button type="button" class="flex min-h-16 w-full items-center gap-3 px-4 text-left font-semibold text-navy hover:bg-fondo" @click="hoja = '{{ $id }}'">
                        <span class="flex size-9 items-center justify-center rounded-full bg-fondo"><x-dynamic-component :component="'lucide-'.$icono" class="size-5" aria-hidden="true" /></span>
                        <span class="flex-1">{{ $texto }}</span>
                        <x-lucide-chevron-right class="size-5 text-muted" aria-hidden="true" />
                    </button>
                @endforeach
                <button type="submit" form="form-salir" class="flex min-h-16 w-full items-center gap-3 px-4 text-left font-semibold text-critico hover:bg-critico-50">
                    <span class="flex size-9 items-center justify-center rounded-full bg-critico-50"><x-lucide-log-out class="size-5" aria-hidden="true" /></span>
                    <span class="flex-1">{{ __('Cerrar sesión') }}</span>
                </button>
            </nav>
        </div>

        <div class="velo" x-show="hoja" x-cloak x-transition.opacity @click="hoja = null"></div>

        {{-- Datos personales --}}
        <template x-if="hoja === 'datos'">
            <div class="hoja max-h-[90dvh] overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="t-datos" x-trap.noscroll="true">
                <div class="flex items-center justify-between">
                    <h2 id="t-datos" class="text-xl font-bold">{{ __('Datos personales') }}</h2>
                    <button type="button" class="flex size-11 items-center justify-center rounded-full hover:bg-fondo" @click="hoja = null" aria-label="{{ __('Cerrar') }}"><x-lucide-x class="size-5" aria-hidden="true" /></button>
                </div>

                <form method="POST" action="{{ route('paciente.perfil.datos') }}" @submit="guardarNombre()">
                    @csrf
                    @method('PUT')
                    {{-- Nombre: SIN atributo name, solo en el dispositivo --}}
                    <div class="mt-4">
                        <label for="nombre" class="campo-label">{{ __('Tu nombre') }}</label>
                        <span class="campo-ayuda flex items-center gap-1.5"><x-lucide-smartphone class="size-4" aria-hidden="true" />{{ __('Se guarda solo en este dispositivo.') }}</span>
                        <input id="nombre" class="campo" x-model="nombre" autocomplete="given-name">
                    </div>

                    <fieldset class="mt-5">
                        <legend class="campo-label">{{ __('Tus enfermedades') }}</legend>
                        <div class="space-y-2">
                            @foreach ($enfermedades as $enfermedad)
                                <label class="opcion cursor-pointer has-checked:border-navy has-checked:bg-navy-50 has-focus-visible:outline-3 has-focus-visible:outline-navy">
                                    <span>{{ $enfermedad->nombre }}</span>
                                    <input type="checkbox" name="enfermedades[]" value="{{ $enfermedad->id }}" class="peer sr-only" @checked($paciente->enfermedades->contains($enfermedad))>
                                    <span class="flex size-7 items-center justify-center rounded-full border-2 border-[#B8C2D0] text-white peer-checked:border-navy peer-checked:bg-navy" aria-hidden="true"><x-lucide-check class="size-4 stroke-3" /></span>
                                </label>
                            @endforeach
                        </div>
                        @error('enfermedades') <p class="campo-error" role="alert">{{ $message }}</p> @enderror
                    </fieldset>
                    <button type="submit" class="btn-primario mt-4 w-full">{{ __('Guardar') }}</button>
                </form>

                <div class="mt-6">
                    <span class="campo-label">{{ __('Tus medicamentos') }}</span>
                    <ul class="divide-y divide-borde rounded-xl border border-borde">
                        @foreach ($paciente->tratamientos as $tratamiento)
                            <li class="flex min-h-14 items-center gap-3 px-4">
                                <span class="flex-1">
                                    <span class="font-semibold text-navy">{{ $tratamiento->farmaco->nombre_comercial }}</span>
                                    @if ($tratamiento->farmaco->pendiente_revision)
                                        <span class="text-sm text-muted">({{ __('pendiente de revisión') }})</span>
                                    @endif
                                </span>
                                @if ($paciente->tratamientos->count() > 1)
                                    <form method="POST" action="{{ route('paciente.perfil.tratamientos.destroy', $tratamiento) }}" x-data @submit="confirm(@js(__('¿Quitar :medicamento de tus medicamentos?', ['medicamento' => $tratamiento->farmaco->nombre_comercial]))) || $event.preventDefault()">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-texto min-h-11 text-sm text-critico">{{ __('Quitar') }}</button>
                                    </form>
                                @endif
                            </li>
                        @endforeach
                    </ul>

                    @if ($farmacosDisponibles->isNotEmpty())
                        <form method="POST" action="{{ route('paciente.perfil.tratamientos.store') }}" class="mt-3 flex gap-2">
                            @csrf
                            <label for="farmaco_id" class="sr-only">{{ __('Añadir medicamento') }}</label>
                            <select id="farmaco_id" name="farmaco_id" class="campo" required>
                                <option value="">{{ __('Añadir medicamento') }}</option>
                                @foreach ($farmacosDisponibles as $farmaco)
                                    <option value="{{ $farmaco->id }}">{{ $farmaco->nombre_comercial }} {{ $farmaco->concentracion }}</option>
                                @endforeach
                            </select>
                            <button type="submit" class="btn-primario shrink-0 px-4">{{ __('Añadir') }}</button>
                        </form>
                        @error('farmaco_id') <p class="campo-error" role="alert">{{ $message }}</p> @enderror
                    @endif
                    <p class="mt-2 text-sm text-muted">{{ __('Las horas, los días y el inventario se cambian en la pestaña Tratamiento.') }}</p>
                </div>
            </div>
        </template>

        {{-- Ajustes --}}
        <template x-if="hoja === 'ajustes'">
            <form method="POST" action="{{ route('paciente.perfil.ajustes') }}" class="hoja max-h-[90dvh] overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="t-ajustes" x-trap.noscroll="true"
                  x-data="{
                      vista: @js(old('vista', $paciente->vista->value)),
                      letra: @js((int) old('tamano_letra', $paciente->tamano_letra)),
                      get minimo() { return this.vista === 'simple' ? 18 : 14 },
                      aplicar() { document.documentElement.style.fontSize = this.letra + 'px'; document.documentElement.dataset.vista = this.vista },
                      cambiar(d) { this.letra = Math.min(26, Math.max(this.minimo, this.letra + d)); this.aplicar() },
                      elegirVista(v) { this.vista = v; if (v === 'simple' && this.letra < 20) this.letra = 20; this.aplicar() },
                  }">
                @csrf
                @method('PUT')
                <div class="flex items-center justify-between">
                    <h2 id="t-ajustes" class="text-xl font-bold">{{ __('Ajustes') }}</h2>
                    <button type="button" class="flex size-11 items-center justify-center rounded-full hover:bg-fondo" @click="hoja = null" aria-label="{{ __('Cerrar') }}"><x-lucide-x class="size-5" aria-hidden="true" /></button>
                </div>

                <div class="mt-4 space-y-5">
                    <div>
                        <label for="tipo_notificacion" class="campo-label">{{ __('Avisos') }}</label>
                        <select id="tipo_notificacion" name="tipo_notificacion" class="campo">
                            @foreach ($avisos as $valor => $texto)
                                <option value="{{ $valor }}" @selected(old('tipo_notificacion', $paciente->tipo_notificacion->value) === $valor)>{{ $texto }}</option>
                            @endforeach
                        </select>
                        <a href="{{ route('paciente.instalar') }}" class="btn-texto text-sm">{{ __('Activar los avisos en este móvil') }}</a>
                    </div>

                    <fieldset>
                        <legend class="campo-label">{{ __('Idioma') }}</legend>
                        <div class="grid grid-cols-3 gap-2">
                            @foreach ($idiomas as $valor => $texto)
                                <label class="opcion cursor-pointer justify-center px-2 has-checked:border-navy has-checked:bg-navy-50 has-focus-visible:outline-3 has-focus-visible:outline-navy" lang="{{ $valor }}">
                                    <input type="radio" name="idioma" value="{{ $valor }}" class="sr-only" @checked(old('idioma', $paciente->idioma) === $valor)>{{ $texto }}
                                </label>
                            @endforeach
                        </div>
                    </fieldset>

                    <fieldset>
                        <legend class="campo-label">{{ __('Tipo de pantalla') }}</legend>
                        <div class="grid grid-cols-2 gap-2">
                            @foreach (['simple' => __('Sencilla'), 'completa' => __('Completa')] as $valor => $texto)
                                <label class="opcion cursor-pointer justify-center has-checked:border-navy has-checked:bg-navy-50 has-focus-visible:outline-3 has-focus-visible:outline-navy">
                                    <input type="radio" name="vista" value="{{ $valor }}" class="sr-only" :checked="vista === '{{ $valor }}'" @change="elegirVista('{{ $valor }}')">{{ $texto }}
                                </label>
                            @endforeach
                        </div>
                    </fieldset>

                    <div>
                        <span class="campo-label">{{ __('Tamaño de letra') }}</span>
                        <input type="hidden" name="tamano_letra" :value="letra">
                        <div class="flex items-center justify-between rounded-xl border border-borde p-2">
                            <button type="button" class="btn-secundario size-12 px-0" @click="cambiar(-2)" :disabled="letra <= minimo" aria-label="{{ __('Reducir letra') }}"><x-lucide-minus class="size-5" aria-hidden="true" /></button>
                            <span class="tnum font-semibold text-navy" aria-live="polite"><span x-text="letra"></span> px</span>
                            <button type="button" class="btn-secundario size-12 px-0" @click="cambiar(2)" :disabled="letra >= 26" aria-label="{{ __('Aumentar letra') }}"><x-lucide-plus class="size-5" aria-hidden="true" /></button>
                        </div>
                    </div>

                    <button type="submit" class="btn-primario w-full">{{ __('Guardar ajustes') }}</button>
                </div>

                <div class="mt-6 border-t border-borde pt-5">
                    <button type="submit" form="form-salir" class="btn w-full bg-critico-50 text-critico hover:bg-critico/15"><x-lucide-log-out class="size-5" aria-hidden="true" />{{ __('Cerrar sesión') }}</button>
                    <p class="mt-2 text-sm text-muted">{{ __('Para volver a entrar necesitarás tu código y tu PIN.') }}</p>
                </div>
            </form>
        </template>
        <form id="form-salir" method="POST" action="{{ route('paciente.logout') }}" class="hidden"
              x-data @submit="confirm(@js(__('¿Cerrar sesión? Para volver a entrar necesitarás tu código y tu PIN.'))) || $event.preventDefault()">
            @csrf
        </form>

        {{-- Privacidad y seguridad --}}
        <template x-if="hoja === 'privacidad'">
            <div class="hoja max-h-[90dvh] overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="t-priv" x-trap.noscroll="true">
                <div class="flex items-center justify-between">
                    <h2 id="t-priv" class="text-xl font-bold">{{ __('Privacidad y seguridad') }}</h2>
                    <button type="button" class="flex size-11 items-center justify-center rounded-full hover:bg-fondo" @click="hoja = null" aria-label="{{ __('Cerrar') }}"><x-lucide-x class="size-5" aria-hidden="true" /></button>
                </div>

                @if ($consentimiento)
                    <details class="group mt-4 rounded-xl border border-borde">
                        <summary class="flex min-h-14 cursor-pointer list-none items-center gap-3 px-4 font-semibold text-navy">
                            <span class="flex-1">{{ __('Aviso legal aceptado') }}</span><x-lucide-chevron-down class="size-5 transition group-open:rotate-180" aria-hidden="true" />
                        </summary>
                        <div class="border-t border-borde px-4 py-3">
                            <p class="text-sm text-muted">{{ __('Versión :version · aceptado el :fecha', ['version' => $consentimiento->avisoLegal->version, 'fecha' => $consentimiento->aceptado_at->format('d/m/Y H:i')]) }}</p>
                            <div class="mt-3 space-y-3 [&_strong]:text-navy">{!! \Illuminate\Support\Str::markdown($consentimiento->avisoLegal->contenido, ['html_input' => 'strip', 'allow_unsafe_links' => false]) !!}</div>
                        </div>
                    </details>
                @endif

                <div class="mt-4 rounded-xl border border-borde p-4">
                    <h3 class="font-sans font-bold text-navy">{{ __('Eliminar mis datos') }}</h3>
                    @if ($eliminacionSolicitada)
                        <p class="mt-1 font-medium text-ok">{{ __('Solicitud enviada el :fecha.', ['fecha' => $eliminacionSolicitada->format('d/m/Y')]) }}</p>
                    @else
                        <p class="mt-1">{{ __('Se enviará una solicitud al equipo de Adhere para borrar tus datos del servidor.') }}</p>
                        <form method="POST" action="{{ route('paciente.perfil.eliminacion') }}" class="mt-3" x-data
                              @submit="confirm(@js(__('¿Seguro? Tu profesional sanitario dejará de ver tus registros.'))) || $event.preventDefault()">
                            @csrf
                            <button type="submit" class="btn w-full border border-critico text-critico">{{ __('Solicitar eliminación') }}</button>
                        </form>
                    @endif
                </div>
            </div>
        </template>

        {{-- Ayuda y soporte --}}
        <template x-if="hoja === 'ayuda'">
            <div class="hoja" role="dialog" aria-modal="true" aria-labelledby="t-ayuda" x-trap.noscroll="true">
                <div class="flex items-center justify-between">
                    <h2 id="t-ayuda" class="text-xl font-bold">{{ __('Ayuda y soporte') }}</h2>
                    <button type="button" class="flex size-11 items-center justify-center rounded-full hover:bg-fondo" @click="hoja = null" aria-label="{{ __('Cerrar') }}"><x-lucide-x class="size-5" aria-hidden="true" /></button>
                </div>
                @if ($videoTutorial)
                    <a href="{{ $videoTutorial }}" target="_blank" rel="noopener" class="mt-4 flex min-h-16 items-center gap-3 rounded-xl border border-borde px-4 hover:bg-fondo">
                        <span class="flex size-10 items-center justify-center rounded-full bg-navy-50 text-navy"><x-lucide-video class="size-5" aria-hidden="true" /></span>
                        <span class="flex-1"><span class="block font-semibold text-navy">{{ __('¿Cómo se usa Adhere?') }}</span><span class="text-sm text-muted">{{ __('Ver vídeo tutorial') }}</span></span>
                    </a>
                @endif
                <a href="mailto:{{ $emailSoporte }}" class="mt-3 flex min-h-16 items-center gap-3 rounded-xl border border-borde px-4 hover:bg-fondo">
                    <span class="flex size-10 items-center justify-center rounded-full bg-navy-50 text-navy"><x-lucide-mail class="size-5" aria-hidden="true" /></span>
                    <span class="flex-1"><span class="block font-semibold text-navy">{{ __('Escríbenos') }}</span><span class="text-sm text-muted">{{ $emailSoporte }}</span></span>
                </a>
            </div>
        </template>
    </div>
</x-layouts.paciente>

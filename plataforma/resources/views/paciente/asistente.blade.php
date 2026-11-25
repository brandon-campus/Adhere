<x-layouts.paciente :titulo="__('Asistente')" pestana="asistente">
    @php
        $maximo = config('adhere.asistente.max_caracteres');
        $variosMedicamentos = $medicamentos->count() > 1;
        // Lo que se envía siempre nombra el medicamento, para que la pregunta se entienda sola.
        // Con un solo medicamento, la etiqueta del chip puede ser corta; con varios, muestra el texto completo.
        $sugerencias = $medicamentos->flatMap(fn (string $m): array => [
            ['etiqueta' => __('¿Para qué sirve :medicamento?', ['medicamento' => $m]), 'mensaje' => __('¿Para qué sirve :medicamento?', ['medicamento' => $m])],
            ['etiqueta' => $variosMedicamentos ? __('¿Qué pasa si no tomo :medicamento?', ['medicamento' => $m]) : __('¿Qué pasa si no la tomo?'), 'mensaje' => __('¿Qué pasa si no tomo :medicamento?', ['medicamento' => $m])],
            ['etiqueta' => $variosMedicamentos ? __('¿Cómo se toma :medicamento?', ['medicamento' => $m]) : __('¿Cómo se toma?'), 'mensaje' => __('¿Cómo se toma :medicamento?', ['medicamento' => $m])],
            ['etiqueta' => $variosMedicamentos ? __('Efectos secundarios de :medicamento', ['medicamento' => $m]) : __('Efectos secundarios'), 'mensaje' => __('Efectos secundarios de :medicamento', ['medicamento' => $m])],
        ]);
        $burbujaAsistente = 'w-fit max-w-full rounded-2xl rounded-tl-sm border border-salud-600/20 bg-salud-50 px-4 py-3 leading-relaxed text-texto';
    @endphp

    <div class="mx-auto flex w-full max-w-3xl flex-col"
         x-data="chatAsistente({
            url: @js(route('paciente.asistente.mensajes.store')),
            conversacionId: @js($conversacionId),
            mensajes: @js($mensajes),
            maximo: @js($maximo),
            {{-- El navegador espera algo más que el servidor, para recibir su mensaje de error en vez de cortar antes. --}}
            segundosEspera: @js(config('adhere.asistente.webhook_segundos_espera') + 10),
            textos: @js([
                'error' => __('Ahora no puedo responderte. Consúltalo con tu médico o farmacéutico.'),
                'sesion' => __('Tu sesión ha caducado. Recarga la página para seguir.'),
                'limite' => __('Has enviado muchas preguntas seguidas. Espera un minuto y vuelve a intentarlo.'),
                'respuesta' => __('El asistente responde:'),
                'alarma' => __('Aviso importante:'),
            ]),
         })"
         @keydown.escape.window="anteriores = false">
        @php
            // "Anteriores" solo tiene sentido si hay alguna conversación distinta de la abierta.
            $hayAnteriores = $conversaciones->contains(fn (array $c): bool => $c['id'] !== $conversacionId);
            $botonCabecera = 'inline-flex min-h-11 items-center gap-1.5 rounded-full border border-borde bg-white px-3 text-sm font-semibold text-navy shadow-card transition hover:bg-navy-50 in-data-[vista=simple]:min-h-12 in-data-[vista=simple]:px-4 in-data-[vista=simple]:text-base';
        @endphp
        <header class="grid grid-cols-[1fr_auto_1fr] items-center gap-2 px-5 pt-4 pb-3 lg:px-0">
            <div>
                @if ($hayAnteriores)
                    <button type="button" class="{{ $botonCabecera }}" @click="anteriores = true" aria-haspopup="dialog">
                        <x-lucide-history class="size-4 shrink-0" aria-hidden="true" />
                        <span class="sr-only sm:not-sr-only solo-completa">{{ __('Anteriores') }}</span>
                        <span class="solo-simple">{{ __('Anteriores') }}</span>
                    </button>
                @endif
            </div>
            <h1 class="text-center font-display text-base font-bold tracking-wide text-navy uppercase">{{ __('Asistente') }}</h1>
            <form method="POST" action="{{ route('paciente.asistente.conversaciones.store') }}" class="flex justify-end" x-show="mensajes.length > 0" x-cloak>
                @csrf
                <button type="submit" class="{{ $botonCabecera }}" :disabled="enviando">
                    <x-lucide-square-pen class="size-4 shrink-0" aria-hidden="true" />
                    <span class="sr-only sm:not-sr-only solo-completa">{{ __('Nueva conversación') }}</span>
                    <span class="solo-simple">{{ __('Nueva') }}</span>
                </button>
            </form>
        </header>

        {{-- Conversaciones anteriores: se reabren con ?c=id --}}
        @if ($hayAnteriores)
            <template x-if="anteriores">
                <div>
                    <div class="velo" @click="anteriores = false"></div>
                    <div class="hoja max-h-[85dvh] overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="titulo-anteriores" x-trap.noscroll="true">
                        <div class="mb-3 flex items-center justify-between gap-3">
                            <h2 id="titulo-anteriores" class="text-lg font-bold">{{ __('Conversaciones anteriores') }}</h2>
                            <button type="button" class="flex size-11 items-center justify-center rounded-full hover:bg-fondo" @click="anteriores = false" aria-label="{{ __('Cerrar') }}"><x-lucide-x class="size-5" aria-hidden="true" /></button>
                        </div>
                        <ul class="divide-y divide-borde">
                            @foreach ($conversaciones as $c)
                                @php $esActual = $c['id'] === $conversacionId; @endphp
                                <li>
                                    <a href="{{ route('paciente.asistente', ['c' => $c['id']]) }}" wire:navigate @if ($esActual) aria-current="page" @endif
                                       class="flex min-h-14 items-center gap-3 rounded-xl px-2 py-3 hover:bg-fondo {{ $esActual ? 'bg-salud-50' : '' }}">
                                        <x-lucide-message-circle class="size-5 shrink-0 text-muted" aria-hidden="true" />
                                        <span class="min-w-0 flex-1">
                                            <span class="block truncate font-semibold text-navy">{{ $c['titulo'] }}</span>
                                            <span class="block text-sm text-muted">{{ ucfirst($c['fecha']->locale(app()->getLocale())->isoFormat(app()->getLocale() === 'en' ? 'D MMMM · HH:mm' : 'D [de] MMMM · HH:mm')) }}</span>
                                        </span>
                                        @if ($esActual)
                                            <span class="shrink-0 text-sm font-semibold text-salud-600">{{ __('Abierta') }}</span>
                                        @endif
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </template>
        @endif

        @if ($simulado)
            <p class="mx-5 mb-3 flex items-center justify-center gap-2 rounded-full border border-aviso bg-aviso-50 px-4 py-2 text-center text-sm font-semibold text-navy lg:mx-0" role="note">
                <x-lucide-flask-conical class="size-4 shrink-0" aria-hidden="true" />{{ __('Respuestas simuladas (prototipo)') }}
            </p>
        @endif

        <section aria-label="{{ __('Conversación con el asistente') }}" class="space-y-5 px-5 pt-1 pb-6 lg:px-0">
            {{-- Bienvenida fija: no sale del modelo. --}}
            <div class="flex items-start gap-2.5">
                <x-paciente.avatar-asistente class="solo-completa" />
                <x-paciente.avatar-asistente tamano="grande" class="solo-simple" />
                <div class="min-w-0 max-w-[85%] lg:max-w-[75%]">
                    <p class="{{ $burbujaAsistente }}"><span class="sr-only">{{ __('El asistente dice:') }} </span>{{ __('Hola. Soy el asistente automático de Adhere. Puedo ayudarte con dudas sobre tu medicación y tu enfermedad. No soy un profesional sanitario ni sustituyo a tu médico.') }}</p>
                </div>
            </div>

            <ol class="space-y-5" aria-label="{{ __('Mensajes') }}">
                <template x-for="mensaje in mensajes" :key="mensaje.id">
                    <li data-mensaje class="scroll-mt-16 lg:scroll-mt-6" :class="mensaje.nuevo && 'mensaje-nuevo'">
                        {{-- Paciente: a la derecha, fondo navy --}}
                        <template x-if="mensaje.rol === 'paciente'">
                            <div class="flex justify-end">
                                <p class="w-fit max-w-[85%] rounded-2xl rounded-tr-sm bg-navy px-4 py-3 leading-relaxed break-words text-white lg:max-w-[75%]" :class="mensaje.pendiente && 'opacity-75'"><span class="sr-only">{{ __('Tú:') }} </span><span class="whitespace-pre-line" x-text="mensaje.contenido"></span></p>
                            </div>
                        </template>

                        {{-- Señal de alarma: texto de la configuración, nunca del modelo --}}
                        <template x-if="mensaje.rol === 'asistente' && mensaje.alarma">
                            <div class="rounded-card border-2 border-critico bg-critico-50 p-4" role="group" aria-label="{{ __('Aviso importante') }}">
                                <p class="flex items-center gap-2 font-bold text-critico">
                                    <x-lucide-triangle-alert class="size-6 shrink-0" aria-hidden="true" />{{ __('Aviso importante') }}
                                </p>
                                <p class="mt-2 font-semibold whitespace-pre-line text-texto" x-text="mensaje.contenido"></p>
                                <a href="tel:112" class="btn mt-3 w-full bg-critico text-white hover:brightness-95 sm:w-auto">
                                    <x-lucide-phone class="size-5" aria-hidden="true" />{{ __('Llamar al 112') }}
                                </a>
                            </div>
                        </template>

                        {{-- Asistente: a la izquierda, fondo claro distinto del de la página, con avatar --}}
                        <template x-if="mensaje.rol === 'asistente' && ! mensaje.alarma">
                            <div class="flex items-start gap-2.5">
                                <x-paciente.avatar-asistente class="solo-completa" />
                                <x-paciente.avatar-asistente tamano="grande" class="solo-simple" />
                                <div class="min-w-0 max-w-[85%] space-y-2 lg:max-w-[75%]">
                                    <div class="{{ $burbujaAsistente }} texto-asistente break-words"><span class="sr-only">{{ __('El asistente dice:') }} </span><div x-html="formatear(mensaje.contenido)"></div></div>
                                    <template x-for="(fuente, i) in mensaje.fuentes" :key="i">
                                        <details class="group w-fit max-w-full rounded-xl border border-borde bg-white text-sm">
                                            <summary class="flex min-h-11 cursor-pointer list-none items-center gap-2 px-3 font-semibold text-navy in-data-[vista=simple]:min-h-12">
                                                <x-lucide-file-text class="size-4 shrink-0" aria-hidden="true" />
                                                <span class="flex-1">{{ __('Fuente:') }} <span x-text="fuente.documento"></span></span>
                                                <x-lucide-chevron-down class="size-4 shrink-0 text-muted motion-safe:transition group-open:rotate-180" aria-hidden="true" />
                                            </summary>
                                            <p class="px-3 pb-3 text-muted" x-text="fuente.extracto || fuente.documento"></p>
                                        </details>
                                    </template>
                                </div>
                            </div>
                        </template>
                    </li>
                </template>
            </ol>

            {{-- Estado de carga y anuncio de mensajes nuevos para lectores de pantalla --}}
            <div aria-live="polite" role="status">
                <div x-show="enviando" x-cloak class="flex items-center gap-2.5">
                    <x-paciente.avatar-asistente class="solo-completa" />
                    <x-paciente.avatar-asistente tamano="grande" class="solo-simple" />
                    <p class="flex items-center gap-2.5 rounded-2xl rounded-tl-sm border border-salud-600/20 bg-salud-50 px-4 py-3 text-muted">
                        <span class="flex items-center gap-1" aria-hidden="true">
                            <span class="punto-escribiendo"></span><span class="punto-escribiendo [animation-delay:150ms]"></span><span class="punto-escribiendo [animation-delay:300ms]"></span>
                        </span>
                        <span>{{ __('El asistente está escribiendo…') }}</span>
                    </p>
                </div>
                <p class="sr-only" x-text="anuncio"></p>
            </div>

            {{-- Error o tiempo agotado: lo escrito vuelve al campo de texto --}}
            <div x-show="error" x-cloak role="alert" class="flex flex-col gap-3 rounded-card border border-mejorable/60 bg-mejorable-50 p-4 sm:flex-row sm:items-center">
                <p class="flex flex-1 items-start gap-2">
                    <x-lucide-info class="mt-0.5 size-5 shrink-0 text-navy" aria-hidden="true" />
                    <span x-text="error"></span>
                </p>
                <button type="button" class="btn-secundario shrink-0" @click="reintentar()" x-show="puedeReintentar" :disabled="enviando">
                    <x-lucide-rotate-ccw class="size-5" aria-hidden="true" />{{ __('Reintentar') }}
                </button>
            </div>
        </section>

        {{-- Pie fijo: sugerencias + campo de texto, encima de la barra inferior (móvil y tablet) o al pie (escritorio) --}}
        <div class="sticky bottom-[calc(4rem+env(safe-area-inset-bottom))] z-20 border-t border-borde bg-fondo/95 px-5 pt-3 pb-2 backdrop-blur lg:bottom-0 lg:px-0 lg:pb-4">
            @if ($sugerencias->isNotEmpty())
                <section aria-label="{{ __('Sugerencias') }}" x-show="! enviando" class="-mx-5 mb-3 lg:mx-0">
                    <ul class="flex gap-2 overflow-x-auto px-5 pb-1 [scrollbar-width:thin] lg:flex-wrap lg:overflow-visible lg:px-0">
                        @foreach ($sugerencias as $chip)
                            <li class="shrink-0">
                                <button type="button"
                                        class="inline-flex min-h-11 items-center gap-1.5 rounded-full border border-salud-600/30 bg-white px-3.5 text-sm font-semibold whitespace-nowrap text-navy shadow-card transition hover:border-salud-600/60 hover:bg-salud-50 disabled:cursor-not-allowed disabled:opacity-60 in-data-[vista=simple]:min-h-12 in-data-[vista=simple]:px-4 in-data-[vista=simple]:text-base"
                                        :disabled="enviando"
                                        @if ($chip['etiqueta'] !== $chip['mensaje']) aria-label="{{ $chip['mensaje'] }}" @endif
                                        @click="enviar(@js($chip['mensaje']))">
                                    <x-lucide-sparkles class="size-3.5 shrink-0 text-salud-600" aria-hidden="true" />{{ $chip['etiqueta'] }}
                                </button>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif

            <form @submit.prevent="enviar(texto)">
                <label for="pregunta-asistente" class="sr-only">{{ __('Escribe tu pregunta') }}</label>
                <div class="flex items-end gap-2 rounded-[1.75rem] border border-[#D0DBE5] bg-white p-1.5 pl-4 shadow-card transition focus-within:border-navy focus-within:ring-2 focus-within:ring-navy/20">
                    <textarea id="pregunta-asistente" x-ref="campo" x-model="texto" rows="1" maxlength="{{ $maximo }}"
                              aria-describedby="contador-asistente aviso-asistente"
                              placeholder="{{ __('Escribe tu pregunta…') }}"
                              :readonly="enviando"
                              @input="ajustarAltura()"
                              @keydown.enter="teclaIntro($event)"
                              class="max-h-40 min-h-11 flex-1 resize-none self-center border-0 bg-transparent py-2.5 leading-snug text-texto placeholder:text-[#8A96A8] focus:outline-none in-data-[vista=simple]:min-h-12"></textarea>
                    <button type="submit"
                            class="flex h-11 min-w-11 shrink-0 items-center justify-center gap-2 rounded-full bg-navy px-3 font-semibold text-white transition hover:bg-navy-700 disabled:cursor-not-allowed disabled:bg-[#B8C2D0] in-data-[vista=simple]:h-12 in-data-[vista=simple]:px-5"
                            :disabled="! texto.trim() || enviando">
                        <x-lucide-send class="size-5" aria-hidden="true" />
                        <span class="sr-only solo-completa">{{ __('Enviar') }}</span>
                        <span class="solo-simple">{{ __('Enviar') }}</span>
                    </button>
                </div>
                <div class="mt-1.5 flex items-start justify-between gap-3 px-1 text-xs text-muted in-data-[vista=simple]:text-sm">
                    <p id="aviso-asistente" class="flex items-start gap-1">
                        <x-lucide-info class="mt-px size-3.5 shrink-0" aria-hidden="true" />
                        <span>{{ __('Asistente automático. No sustituye a tu médico. Si es una urgencia, llama al') }} <a href="tel:112" class="font-bold text-critico underline underline-offset-2">112</a>.</span>
                    </p>
                    <p id="contador-asistente" class="shrink-0 tnum" :class="texto.length >= maximo && 'font-semibold text-critico'">
                        <span x-text="texto.length">0</span>/{{ $maximo }}<span class="sr-only"> {{ __('caracteres') }}</span>
                    </p>
                </div>
            </form>
        </div>
    </div>
</x-layouts.paciente>

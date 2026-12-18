<x-layouts.paciente :titulo="__('Mi enfermedad')" pestana="enfermedad">
    @php
        $etiquetas = ['video' => __('Vídeo'), 'texto' => __('Información'), 'audio' => __('Audio')];
        $youtube = function (?string $url): ?string {
            if (! $url || ! preg_match('~(?:youtu\.be/|youtube\.com/(?:watch\?v=|embed/|shorts/))([A-Za-z0-9_-]{11})~', $url, $m)) {
                return null;
            }

            return 'https://www.youtube-nocookie.com/embed/'.$m[1];
        };
    @endphp

    <h1 class="sr-only">{{ __('Mi enfermedad') }}</h1>

    <div class="space-y-6 px-5 pt-5 pb-6 lg:px-0 lg:pt-10">
        {{-- Un bloque por enfermedad, con su nombre en la cabecera --}}
        @foreach ($enfermedades as $enfermedad)
            <section class="card overflow-hidden" aria-labelledby="enf-{{ $enfermedad->id }}">
                <h2 id="enf-{{ $enfermedad->id }}" class="flex min-h-14 items-center gap-3 bg-navy px-4 py-3 text-lg font-bold text-white">
                    <x-lucide-book-open class="size-5 shrink-0 text-salud" aria-hidden="true" />{{ $enfermedad->nombre }}
                </h2>

                @if ($enfermedad->contenidos->isEmpty())
                    <p class="p-4 text-muted">{{ __('Pronto encontrarás aquí información sobre tu enfermedad.') }}</p>
                @else
                    <div class="divide-y divide-borde">
                        @foreach ($enfermedad->contenidos as $contenido)
                            @php
                                $tipo = $contenido->tipo->value;
                                $etiqueta = $etiquetas[$tipo];
                                $icono = $contenido->icono();
                                $embed = $tipo === 'video' ? $youtube($contenido->url) : null;
                            @endphp
                            <details class="group" x-data="{ abierto: false }" @toggle="abierto = $el.open">
                                <summary class="flex min-h-16 cursor-pointer list-none items-center gap-3 px-4 py-2 hover:bg-fondo">
                                    @if ($icono)
                                        <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-fondo text-navy"><x-dynamic-component :component="'lucide-'.$icono" class="size-5" aria-hidden="true" /></span>
                                    @endif
                                    <span class="min-w-0 flex-1">
                                        @if ($tipo !== 'texto')
                                            <span class="block text-sm text-muted">{{ $etiqueta }}</span>
                                        @endif
                                        <span class="block font-semibold text-navy">{{ $contenido->titulo }}</span>
                                    </span>
                                    <x-lucide-chevron-down class="size-5 shrink-0 text-muted motion-safe:transition group-open:rotate-180" aria-hidden="true" />
                                </summary>
                                <div class="space-y-4 px-4 pt-1 pb-5">
                                    {{-- Solo existen mientras está abierto: no se cargan antes y al cerrarlo dejan de sonar. --}}
                                    @if ($embed)
                                        <template x-if="abierto">
                                            <iframe class="aspect-video w-full rounded-card" src="{{ $embed }}" title="{{ $contenido->titulo }}"
                                                    allow="accelerometer; encrypted-media; gyroscope; picture-in-picture" allowfullscreen referrerpolicy="strict-origin-when-cross-origin"></iframe>
                                        </template>
                                    @elseif ($tipo === 'audio')
                                        <template x-if="abierto">
                                            <audio class="w-full" controls preload="none" src="{{ $contenido->url }}"></audio>
                                        </template>
                                    @endif
                                    @if ($contenido->esConsejos() && filled($contenido->cuerpo))
                                        {{-- Consejos: cada punto resumido en su título; la explicación se despliega al tocarlo --}}
                                        @php ['puntos' => $puntos, 'fuente' => $fuente] = $contenido->puntos(); @endphp
                                        <ul class="space-y-2">
                                            @foreach ($puntos as $punto)
                                                <li class="rounded-xl border border-borde">
                                                    @if ($punto['titulo'] !== '' && $punto['texto'] !== '')
                                                        <div x-data="{ abierto: false }">
                                                            <button type="button" class="flex min-h-12 w-full items-center gap-3 px-3 py-2 text-left font-semibold text-navy" @click="abierto = !abierto" :aria-expanded="abierto.toString()">
                                                                <span class="flex size-7 shrink-0 items-center justify-center rounded-full bg-salud-50 text-salud-600" aria-hidden="true">
                                                                    <x-lucide-plus class="size-4" x-show="!abierto" />
                                                                    <x-lucide-minus class="size-4" x-show="abierto" x-cloak />
                                                                </span>
                                                                <span class="min-w-0 flex-1">{{ $punto['titulo'] }}</span>
                                                            </button>
                                                            <p class="px-3 pb-3 pl-13 whitespace-pre-line" x-show="abierto" x-cloak>{{ $punto['texto'] }}</p>
                                                        </div>
                                                    @else
                                                        <p class="flex min-h-12 items-center gap-3 px-3 py-2 {{ $punto['titulo'] !== '' ? 'font-semibold text-navy' : '' }}">
                                                            <span class="flex size-7 shrink-0 items-center justify-center rounded-full bg-salud-50 text-salud-600" aria-hidden="true"><x-lucide-check class="size-4" /></span>
                                                            <span class="min-w-0 flex-1">{{ $punto['titulo'] !== '' ? $punto['titulo'] : $punto['texto'] }}</span>
                                                        </p>
                                                    @endif
                                                </li>
                                            @endforeach
                                        </ul>
                                        @if ($fuente)
                                            <p class="text-sm text-muted">{{ $fuente }}</p>
                                        @endif
                                    @elseif (filled($contenido->cuerpo))
                                        <p class="whitespace-pre-line">{{ $contenido->cuerpo }}</p>
                                    @endif
                                </div>
                            </details>
                        @endforeach
                    </div>
                @endif
            </section>
        @endforeach
    </div>
</x-layouts.paciente>

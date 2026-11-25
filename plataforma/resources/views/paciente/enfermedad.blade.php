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

    <div x-data="{ abierto: null }" @keydown.escape.window="abierto = null">
        <header class="app-header">{{ __('Mi enfermedad') }}</header>

        <div class="space-y-8 px-5 pb-6 lg:space-y-10 lg:px-0">
            @foreach ($enfermedades as $enfermedad)
                <section aria-labelledby="enf-{{ $enfermedad->id }}">
                    <h1 id="enf-{{ $enfermedad->id }}" class="mb-3 text-xl font-bold">{{ $enfermedad->nombre }}</h1>

                    @if ($enfermedad->contenidos->isEmpty())
                        <p class="card p-4 text-muted">{{ __('Pronto encontrarás aquí información sobre tu enfermedad.') }}</p>
                    @else
                        <div class="grid grid-cols-2 items-start gap-3 md:grid-cols-3 lg:grid-cols-4 lg:gap-5">
                            @foreach ($enfermedad->contenidos as $contenido)
                                @php $tipo = $contenido->tipo->value; @endphp
                                <button type="button" class="card overflow-hidden text-left hover:border-navy/40 {{ $tipo === 'video' ? 'col-span-2' : '' }}" @click="abierto = {{ $contenido->id }}">
                                    @if ($tipo === 'video')
                                        <span class="flex aspect-video items-center justify-center bg-navy">
                                            <span class="flex size-16 items-center justify-center rounded-full bg-salud text-navy"><x-lucide-play class="size-7 fill-navy" aria-hidden="true" /></span>
                                        </span>
                                    @endif
                                    <span class="block p-4">
                                        @if ($tipo !== 'video')
                                            <span class="mb-3 flex size-10 items-center justify-center rounded-full bg-fondo text-navy">
                                                @if ($tipo === 'audio') <x-lucide-headphones class="size-5" aria-hidden="true" /> @else <x-lucide-heart-pulse class="size-5" aria-hidden="true" /> @endif
                                            </span>
                                        @endif
                                        <span class="block text-sm font-bold tracking-wide text-muted uppercase">{{ $etiquetas[$tipo] }}</span>
                                        <span class="mt-0.5 block font-bold text-navy">{{ $contenido->titulo }}</span>
                                    </span>
                                </button>

                                {{-- Detalle --}}
                                <template x-if="abierto === {{ $contenido->id }}">
                                    <div>
                                        <div class="velo" @click="abierto = null"></div>
                                        <div class="hoja max-h-[90dvh] overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="contenido-{{ $contenido->id }}" x-trap.noscroll="true">
                                            <div class="flex items-start justify-between gap-3">
                                                <h2 id="contenido-{{ $contenido->id }}" class="text-xl font-bold">{{ $contenido->titulo }}</h2>
                                                <button type="button" class="-mt-1 flex size-11 shrink-0 items-center justify-center rounded-full hover:bg-fondo" @click="abierto = null" aria-label="{{ __('Cerrar') }}"><x-lucide-x class="size-5" aria-hidden="true" /></button>
                                            </div>
                                            @if ($tipo === 'video' && ($embed = $youtube($contenido->url)))
                                                <iframe class="mt-4 aspect-video w-full rounded-card" src="{{ $embed }}" title="{{ $contenido->titulo }}" loading="lazy"
                                                        allow="accelerometer; encrypted-media; gyroscope; picture-in-picture" allowfullscreen referrerpolicy="strict-origin-when-cross-origin"></iframe>
                                            @elseif ($tipo === 'audio')
                                                <audio class="mt-4 w-full" controls preload="none" src="{{ $contenido->url }}"></audio>
                                            @endif
                                            @if (filled($contenido->cuerpo))
                                                <p class="mt-4 whitespace-pre-line">{{ $contenido->cuerpo }}</p>
                                            @endif
                                        </div>
                                    </div>
                                </template>
                            @endforeach
                        </div>
                    @endif
                </section>
            @endforeach
        </div>
    </div>
</x-layouts.paciente>

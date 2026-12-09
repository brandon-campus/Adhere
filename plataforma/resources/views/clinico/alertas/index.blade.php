<x-layouts.clinico :titulo="__('Alertas críticas')" activa="alertas">
    @php
        $estilos = [
            'critica' => ['icono' => 'trending-down', 'clase' => 'bg-[#FDECEC] text-[#C8102E]'],
            'sin_registro' => ['icono' => 'calendar-x', 'clase' => 'bg-[#FFF4E5] text-[#B45309]'],
            'inventario' => ['icono' => 'package-x', 'clase' => 'bg-[#EEF2F8] text-[#163A63]'],
            'cambios_registro' => ['icono' => 'file-pen-line', 'clase' => 'bg-[#EEF2F8] text-[#163A63]'],
            'urgencia' => ['icono' => 'siren', 'clase' => 'bg-[#FDECEC] text-[#C8102E]'],
        ];
        $filtroUrl = fn (array $cambios): string => route('clinico.alertas.index', array_filter([
            'tipo' => $tipo,
            'revisadas' => $verRevisadas ? 1 : null,
            ...$cambios,
        ], fn ($valor) => $valor !== null && $valor !== ''));
    @endphp

    <div class="overflow-hidden rounded-[1.75rem] bg-white p-9 shadow-card">
        <h1 class="font-display text-4xl leading-tight font-bold tracking-tight text-[#0B1220]">{{ __('Alertas críticas') }}</h1>
        <p class="mt-1.5 text-lg text-[#334155]">{{ __('Se actualizan cada hora con los registros de tus pacientes.') }}</p>

        <div class="mt-6 flex flex-wrap items-center justify-between gap-4">
            <nav class="flex flex-wrap gap-2.5" aria-label="{{ __('Filtrar por tipo de alerta') }}">
                @foreach (['' => __('Todas'), ...collect(\App\Enums\TipoAlerta::cases())->mapWithKeys(fn ($t) => [$t->value => $t->etiqueta()])] as $valor => $texto)
                    <a href="{{ $filtroUrl(['tipo' => $valor]) }}" @if ($tipo === $valor) aria-current="true" @endif
                       class="flex h-10 items-center rounded-full px-4 text-base font-semibold transition {{ $tipo === $valor ? 'bg-[#163A63] text-white shadow-card' : 'bg-[#F0F4F9] text-[#0B1220] hover:bg-[#E3E9F1]' }}">{{ $texto }}</a>
                @endforeach
            </nav>
            <a href="{{ $filtroUrl(['revisadas' => $verRevisadas ? null : 1]) }}" class="flex min-h-10 items-center gap-2 text-base font-semibold text-navy hover:underline">
                @if ($verRevisadas)
                    <x-lucide-eye-off class="size-4" aria-hidden="true" />{{ __('Ocultar revisadas') }}
                @else
                    <x-lucide-eye class="size-4" aria-hidden="true" />{{ __('Mostrar también las revisadas') }}
                @endif
            </a>
        </div>

        <ul class="mt-7 divide-y divide-[#E3E9F1] overflow-hidden rounded-[1.25rem] border border-[#E3E9F1]">
            @forelse ($alertas as $alerta)
                @php
                    $estilo = $estilos[$alerta->tipo->value];
                    $detalle = $alerta->detalle ?? [];
                    $descripcion = match ($alerta->tipo) {
                        \App\Enums\TipoAlerta::Critica => __('Adherencia baja en: :medicamentos', ['medicamentos' => collect($detalle['medicamentos'] ?? [])
                            ->map(fn ($m) => $m['medicamento'].($m['porcentaje'] === null ? '' : ' ('.$m['porcentaje'].' %)'))->join(', ')]),
                        \App\Enums\TipoAlerta::SinRegistro => trans_choice('{1} :count día sin registrar ninguna toma|[2,*] :count días sin registrar ninguna toma', $detalle['dias'] ?? 0),
                        \App\Enums\TipoAlerta::Inventario => __(':medicamento: sin unidades en el inventario', ['medicamento' => $detalle['medicamento'] ?? '']),
                        \App\Enums\TipoAlerta::CambiosRegistro => __('Al registrarse cambió el tratamiento que le indicaste:'),
                        \App\Enums\TipoAlerta::Urgencia => __('El asistente detectó una posible urgencia el :fecha y le indicó llamar al 112.', ['fecha' => $alerta->created_at->format('j/n/Y H:i')]),
                    };
                @endphp
                <li class="flex flex-wrap items-center gap-5 px-6 py-5 {{ $alerta->revisada_at ? 'bg-[#FAFCFE] opacity-70' : '' }}">
                    <span class="flex size-12 shrink-0 items-center justify-center rounded-xl {{ $estilo['clase'] }}">
                        <x-dynamic-component :component="'lucide-'.$estilo['icono']" class="size-6" aria-hidden="true" />
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="flex flex-wrap items-center gap-x-3 gap-y-1">
                            <a href="{{ route('clinico.pacientes.show', $alerta->paciente) }}" class="font-mono text-base font-bold text-[#0B1220] hover:underline">{{ $alerta->paciente->codigo }}</a>
                            <span class="text-sm font-bold tracking-wide text-[#475569] uppercase">{{ $alerta->tipo->etiqueta() }}</span>
                        </p>
                        <p class="mt-0.5 text-base text-[#334155]">{{ $descripcion }}</p>
                        @if ($alerta->tipo === \App\Enums\TipoAlerta::CambiosRegistro)
                            <x-clinico.cambios-tratamiento :cambios="$detalle['cambios'] ?? []" class="mt-1.5 space-y-1 border-l-2 border-[#D5DCE6] pl-3" />
                        @endif
                        <p class="mt-0.5 text-sm text-[#64748B]">
                            {{ __('Desde el :fecha', ['fecha' => $alerta->created_at->isoFormat('l')]) }}
                            @if ($alerta->revisada_at)
                                · {{ __('Revisada por :nombre el :fecha', ['nombre' => $alerta->revisor?->name ?? '—', 'fecha' => $alerta->revisada_at->isoFormat('l')]) }}
                            @endif
                        </p>
                    </div>
                    @unless ($alerta->revisada_at)
                        <form method="POST" action="{{ route('clinico.alertas.revisar', $alerta) }}">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="btn-secundario min-h-11 text-sm" aria-label="{{ __('Marcar como revisada la alerta de :codigo', ['codigo' => $alerta->paciente->codigo]) }}">
                                <x-lucide-check class="size-4" aria-hidden="true" />{{ __('Marcar revisada') }}
                            </button>
                        </form>
                    @endunless
                </li>
            @empty
                <li class="px-6 py-12 text-center text-muted">{{ __('No hay alertas pendientes.') }}</li>
            @endforelse
        </ul>

        @if ($alertas->hasPages())
            <div class="mt-6">{{ $alertas->links() }}</div>
        @endif
    </div>
</x-layouts.clinico>

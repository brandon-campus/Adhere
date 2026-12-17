@props(['suplementos', 'tratamiento' => null])

{{-- Suplementos que toma el paciente: solo el nombre, sin horarios ni tomas. --}}
<section class="card p-4" aria-labelledby="titulo-suplementos" x-data="{ abierto: @js($errors->has('nombre')) }">
    <h2 id="titulo-suplementos" class="font-sans text-base font-semibold text-navy">{{ __('¿Tomas algún suplemento?') }}</h2>
    @if ($suplementos->isNotEmpty())
        <ul class="mt-2 divide-y divide-borde">
            @foreach ($suplementos as $suplemento)
                <li class="flex min-h-12 items-center justify-between gap-3">
                    <span class="min-w-0 break-words">{{ $suplemento->nombre }}</span>
                    <form method="POST" action="{{ route('paciente.suplementos.destroy', $suplemento) }}">
                        @csrf
                        @method('DELETE')
                        <input type="hidden" name="t" value="{{ $tratamiento?->id }}">
                        <button type="submit" class="btn-texto min-h-11 text-sm text-critico" aria-label="{{ __('Quitar :nombre', ['nombre' => $suplemento->nombre]) }}">{{ __('Quitar') }}</button>
                    </form>
                </li>
            @endforeach
        </ul>
    @endif
    <button type="button" class="btn-texto mt-1" x-show="!abierto" @click="abierto = true; $nextTick(() => $refs.nombre.focus())"><x-lucide-plus class="size-4" aria-hidden="true" />{{ __('Añadir') }}</button>
    <form method="POST" action="{{ route('paciente.suplementos.store') }}" class="mt-2" x-show="abierto" x-cloak>
        @csrf
        <input type="hidden" name="t" value="{{ $tratamiento?->id }}">
        <label for="suplemento" class="campo-label text-sm">{{ __('Nombre del suplemento') }}</label>
        <div class="flex gap-2">
            <input id="suplemento" name="nombre" class="campo" x-ref="nombre" value="{{ old('nombre') }}" maxlength="120" autocomplete="off" required>
            <button type="submit" class="btn-primario shrink-0">{{ __('Añadir') }}</button>
        </div>
        @error('nombre') <p class="campo-error" role="alert">{{ $message }}</p> @enderror
    </form>
</section>

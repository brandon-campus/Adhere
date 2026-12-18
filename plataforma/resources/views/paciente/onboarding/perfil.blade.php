<x-layouts.paciente :titulo="__('Tu perfil')">
    <div class="grid grid-cols-2 gap-2" aria-hidden="true">
        <span class="h-1.5 rounded-full bg-navy"></span><span class="h-1.5 rounded-full bg-borde"></span>
    </div>
    {{-- Pantalla compacta para que quepa entera en el móvil sin hacer scroll --}}
    <div class="mt-4 flex items-baseline justify-between gap-3">
        <h1 class="text-2xl font-bold">{{ __('Tu perfil') }}</h1>
        <p class="text-muted">{{ __('Paso 1 de 2') }}</p>
    </div>

    @php $seleccionadas = collect(old('enfermedades', $previo['enfermedades'] ?? []))->map(fn ($id) => (int) $id); @endphp

    <form method="POST" action="{{ route('paciente.registro.perfil.store') }}" class="mt-4 space-y-4" novalidate
          x-data="{
              nombre: (() => { try { return localStorage.getItem('adhere.nombre') || '' } catch (e) { return '' } })(),
              guardarNombre() {
                  try { this.nombre.trim() ? localStorage.setItem('adhere.nombre', this.nombre.trim()) : localStorage.removeItem('adhere.nombre') } catch (e) {}
              },
          }"
          @submit="guardarNombre()">
        @csrf

        <div>
            <label for="codigo" class="campo-label">{{ __('Código del paciente') }} <span class="text-critico" aria-hidden="true">*</span></label>
            <span id="codigo-ayuda" class="campo-ayuda">{{ __('Te lo entrega tu profesional sanitario.') }}</span>
            <input id="codigo" name="codigo" class="campo codigo-paciente" value="{{ old('codigo', $previo['codigo'] ?? '') }}"
                   autocomplete="off" autocapitalize="characters" spellcheck="false" placeholder="PAC-TGN-001" required
                   aria-describedby="codigo-ayuda @error('codigo') codigo-error @enderror" @error('codigo') aria-invalid="true" @enderror>
            @error('codigo')
                <p id="codigo-error" class="campo-error" role="alert">{{ $message }}</p>
            @enderror
        </div>

        {{-- Nombre: SIN atributo name. Solo se guarda en este dispositivo (PRD §4.1). --}}
        <div>
            <label for="nombre" class="campo-label">{{ __('Tu nombre') }} <span class="font-normal text-muted">({{ __('opcional') }})</span></label>
            <span id="nombre-ayuda" class="campo-ayuda flex items-center gap-1.5"><x-lucide-smartphone class="size-4" aria-hidden="true" />{{ __('Se guarda solo en este dispositivo.') }}</span>
            <input id="nombre" class="campo" x-model="nombre" autocomplete="given-name" placeholder="{{ __('Ejemplo: María') }}" aria-describedby="nombre-ayuda">
        </div>

        @if ($telefonoHabilitado)
            <div>
                <label for="telefono" class="campo-label">{{ __('Teléfono') }} <span class="font-normal text-muted">({{ __('opcional') }})</span></label>
                <input id="telefono" name="telefono" type="tel" class="campo tnum" value="{{ old('telefono', $previo['telefono'] ?? '') }}" autocomplete="tel" placeholder="+34">
                @error('telefono')
                    <p class="campo-error" role="alert">{{ $message }}</p>
                @enderror
            </div>
        @endif

        <fieldset>
            <legend class="campo-label">{{ __('PIN de 4 números') }} <span class="text-critico" aria-hidden="true">*</span></legend>
            <span id="pin-ayuda" class="campo-ayuda">{{ __('Lo necesitarás junto a tu código si cambias de móvil.') }}</span>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label for="pin" class="sr-only">{{ __('PIN') }}</label>
                    <input id="pin" name="pin" type="password" inputmode="numeric" maxlength="4" autocomplete="new-password" placeholder="{{ __('PIN') }}"
                           class="campo tnum text-center text-xl tracking-[0.5em]" aria-describedby="pin-ayuda" required>
                </div>
                <div>
                    <label for="pin_confirmation" class="sr-only">{{ __('Repite el PIN') }}</label>
                    <input id="pin_confirmation" name="pin_confirmation" type="password" inputmode="numeric" maxlength="4" autocomplete="new-password" placeholder="{{ __('Repetir') }}"
                           class="campo tnum text-center text-xl tracking-[0.5em]" required>
                </div>
            </div>
            @error('pin')
                <p class="campo-error" role="alert">{{ $message }}</p>
            @enderror
        </fieldset>

        <fieldset>
            <legend class="campo-label">{{ __('Tus enfermedades') }} <span class="text-critico" aria-hidden="true">*</span> <span class="font-normal text-muted">({{ __('al menos una') }})</span></legend>
            <div class="grid grid-cols-2 gap-2">
                @foreach ($enfermedades as $enfermedad)
                    <label class="opcion relative cursor-pointer justify-center px-3 text-center leading-tight hyphens-auto break-words has-checked:border-navy has-checked:bg-navy-50 has-focus-visible:outline-3 has-focus-visible:outline-navy">
                        <input type="checkbox" name="enfermedades[]" value="{{ $enfermedad->id }}" class="peer sr-only" @checked($seleccionadas->contains($enfermedad->id))>
                        <span class="min-w-0">{{ $enfermedad->nombre }}</span>
                        <span class="absolute top-1 right-1 hidden size-5 items-center justify-center rounded-full bg-navy text-white peer-checked:flex" aria-hidden="true">
                            <x-lucide-check class="size-3.5 stroke-3" />
                        </span>
                    </label>
                @endforeach
            </div>
            @error('enfermedades')
                <p class="campo-error" role="alert">{{ $message }}</p>
            @enderror
        </fieldset>

        <button type="submit" class="btn-primario w-full">{{ __('Continuar') }}<x-lucide-arrow-right class="size-5" aria-hidden="true" /></button>
    </form>
</x-layouts.paciente>

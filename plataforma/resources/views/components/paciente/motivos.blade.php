{{-- Las dos listas de "¿Por qué no la has tomado?". Necesita un x-data con `motivo`, `otras` y `cambiar(valor)`. --}}
@props(['opciones'])

<fieldset x-show="!otras" class="mt-5 space-y-2">
    <legend class="sr-only">{{ __('Motivo') }}</legend>
    @foreach ($opciones->get(\App\Enums\MenuBarrera::Principal->value, collect()) as $barrera)
        <x-paciente.motivo :valor="$barrera->id" :texto="$barrera->texto" />
    @endforeach
    <button type="button" class="opcion min-h-16 cursor-pointer text-lg" @click="cambiar(true)">
        {{ __('Otro motivo') }}<x-lucide-chevron-right class="size-6 shrink-0" aria-hidden="true" />
    </button>
</fieldset>

<fieldset x-show="otras" x-cloak class="mt-5 space-y-2">
    <legend class="sr-only">{{ __('Otro motivo') }}</legend>
    @foreach ($opciones->get(\App\Enums\MenuBarrera::Otro->value, collect()) as $barrera)
        <x-paciente.motivo :valor="$barrera->id" :texto="$barrera->texto" />
    @endforeach
    <x-paciente.motivo :valor="\App\Http\Requests\Paciente\BarrerasRequest::OTRA" :texto="__('Otra cosa distinta')" :ayuda="__('Cuéntaselo al asistente')" />
</fieldset>

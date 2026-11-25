@props(['cambios'])

{{-- Cambios que hizo el paciente al registrarse respecto al tratamiento indicado. --}}
<ul {{ $attributes->merge(['class' => 'space-y-1.5']) }}>
    @foreach ($cambios as $cambio)
        <li class="text-base text-[#334155]">
            <span class="font-semibold text-[#0B1220]">{{ $cambio['medicamento'] }}</span>:
            @switch($cambio['tipo'])
                @case('quitado')
                    {{ __('lo quitó') }} <span class="text-[#64748B]">({{ __('indicado: :pauta', ['pauta' => \App\Support\ResumenPauta::texto($cambio['antes'])]) }})</span>
                    @break
                @case('anadido')
                    {{ __('lo añadió') }} <span class="text-[#64748B]">({{ \App\Support\ResumenPauta::texto($cambio['despues']) }})</span>
                    @break
                @default
                    <span class="text-[#64748B] line-through">{{ \App\Support\ResumenPauta::texto($cambio['antes']) }}</span>
                    → {{ \App\Support\ResumenPauta::texto($cambio['despues']) }}
            @endswitch
        </li>
    @endforeach
</ul>

{{-- Confirmación propia de la app (en lugar del cartel del navegador), una por layout. El formulario la pide con
     @submit.prevent="$dispatch('confirmar', { form: $el, titulo, texto, boton })"; sin JavaScript se envía directamente. --}}
<div x-data="{ pedido: null }" @confirmar.window="pedido = $event.detail" @keydown.escape.window="pedido = null">
    <template x-if="pedido">
        <div>
            <div class="velo z-[55]!" @click="pedido = null"></div>
            <div class="modal pointer-events-none z-[60]!">
                <div class="card pointer-events-auto w-full max-w-sm p-5 text-texto shadow-flotante" role="alertdialog" aria-modal="true"
                     aria-labelledby="titulo-confirmar" aria-describedby="texto-confirmar" x-trap.noscroll="pedido">
                    <h2 id="titulo-confirmar" class="text-xl font-bold" x-text="pedido.titulo"></h2>
                    <p id="texto-confirmar" class="mt-2 text-lg" x-text="pedido.texto"></p>
                    <div class="mt-5 grid gap-3">
                        {{-- submit() del formulario no vuelve a disparar el evento: se envía de verdad. --}}
                        <button type="button" class="btn min-h-14 w-full bg-critico-50 text-lg text-critico hover:bg-critico/15" x-text="pedido.boton" @click="pedido.form.submit()"></button>
                        <button type="button" class="btn-secundario min-h-14" @click="pedido = null" x-init="$el.focus()">{{ __('Cancelar') }}</button>
                    </div>
                </div>
            </div>
        </div>
    </template>
</div>

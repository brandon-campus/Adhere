<x-layouts.paciente :titulo="__('Instala Adhere')">
    <div x-data="{
            ios: /iphone|ipad|ipod/i.test(navigator.userAgent) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1),
            instalada: matchMedia('(display-mode: standalone)').matches || navigator.standalone === true,
            permiso: 'Notification' in window ? Notification.permission : 'unsupported',
            evento: null,
            get bloqueadoIos() { return this.ios && !this.instalada },
            init() {
                addEventListener('beforeinstallprompt', (e) => { e.preventDefault(); this.evento = e });
                addEventListener('appinstalled', () => this.instalada = true);
            },
            async instalar() {
                this.evento?.prompt();
                const r = await this.evento?.userChoice;
                if (r?.outcome === 'accepted') this.instalada = true;
            },
            async pedirPermiso() {
                this.permiso = await Notification.requestPermission();
                if (this.permiso === 'granted') await window.adhereActivarPush();
            },
         }" class="flex flex-1 flex-col">
        <h1 class="text-2xl font-bold">{{ __('Instala Adhere y activa los avisos') }}</h1>
        <p class="mt-2 text-muted">{{ __('Así tendrás Adhere en tu pantalla de inicio y te recordará cada toma.') }}</p>

        {{-- Paso A: instalar --}}
        <section class="card mt-6 p-5" aria-labelledby="paso-instalar">
            <div class="flex items-center gap-3">
                <span class="flex size-9 shrink-0 items-center justify-center rounded-full font-bold text-white" :class="instalada ? 'bg-ok' : 'bg-navy'">
                    <x-lucide-check class="size-5 stroke-3" x-show="instalada" aria-hidden="true" /><span x-show="!instalada">1</span>
                </span>
                <h2 id="paso-instalar" class="text-lg font-bold">{{ __('Añadir a la pantalla de inicio') }}</h2>
            </div>
            <p x-show="instalada" class="mt-3 font-medium text-ok">{{ __('Adhere ya está instalada.') }}</p>

            <ol x-show="!instalada && ios" class="mt-4 space-y-3">
                <li class="flex gap-3"><span class="font-bold text-navy">1.</span><span>{{ __('Pulsa el botón Compartir en la barra de Safari.') }} <x-lucide-share class="inline size-5 align-middle text-navy" aria-hidden="true" /></span></li>
                <li class="flex gap-3"><span class="font-bold text-navy">2.</span><span>{{ __('Elige «Añadir a pantalla de inicio».') }} <x-lucide-square-plus class="inline size-5 align-middle text-navy" aria-hidden="true" /></span></li>
                <li class="flex gap-3"><span class="font-bold text-navy">3.</span><span>{{ __('Pulsa «Añadir» y abre Adhere desde el nuevo icono.') }}</span></li>
            </ol>
            <div x-show="!instalada && !ios" class="mt-4">
                <button type="button" class="btn-primario w-full" x-show="evento" @click="instalar"><x-lucide-download class="size-5" aria-hidden="true" />{{ __('Instalar Adhere') }}</button>
                <ol class="space-y-3" x-show="!evento">
                    <li class="flex gap-3"><span class="font-bold text-navy">1.</span><span>{{ __('Pulsa el menú de Chrome.') }} <x-lucide-ellipsis-vertical class="inline size-5 align-middle text-navy" aria-hidden="true" /></span></li>
                    <li class="flex gap-3"><span class="font-bold text-navy">2.</span><span>{{ __('Elige «Instalar aplicación» o «Añadir a pantalla de inicio».') }}</span></li>
                </ol>
            </div>
        </section>

        {{-- Paso B: avisos (en iOS solo con la app instalada) --}}
        <section class="card mt-4 p-5" :class="bloqueadoIos && 'opacity-60'" aria-labelledby="paso-avisos">
            <div class="flex items-center gap-3">
                <span class="flex size-9 shrink-0 items-center justify-center rounded-full font-bold text-white" :class="permiso === 'granted' ? 'bg-ok' : 'bg-navy'">
                    <x-lucide-check class="size-5 stroke-3" x-show="permiso === 'granted'" aria-hidden="true" /><span x-show="permiso !== 'granted'">2</span>
                </span>
                <h2 id="paso-avisos" class="text-lg font-bold">{{ __('Activar los avisos') }}</h2>
            </div>
            <p class="mt-3" x-show="bloqueadoIos">{{ __('En iPhone, los avisos se activan después de abrir Adhere desde la pantalla de inicio.') }}</p>
            <p class="mt-3 font-medium text-ok" x-show="permiso === 'granted'">{{ __('Avisos activados.') }}</p>
            <p class="mt-3 text-critico" x-show="permiso === 'denied'">{{ __('Los avisos están bloqueados. Puedes activarlos en los ajustes del móvil, en Notificaciones › Adhere.') }}</p>
            <button type="button" class="btn-primario mt-4 w-full" x-show="permiso === 'default' && !bloqueadoIos" @click="pedirPermiso"><x-lucide-bell class="size-5" aria-hidden="true" />{{ __('Activar avisos') }}</button>
        </section>

        <div class="mt-auto pt-8">
            <a href="{{ route('paciente.inicio') }}" class="w-full" :class="permiso === 'granted' ? 'btn-primario' : 'btn-secundario'"
               x-text="permiso === 'granted' ? @js(__('Empezar')) : @js(__('Hacerlo más tarde'))">{{ __('Hacerlo más tarde') }}</a>
        </div>
    </div>
</x-layouts.paciente>

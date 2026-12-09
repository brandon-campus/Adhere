<x-layouts.impresion :titulo="__('Credenciales de acceso')">
    <h1>{{ __('Tu acceso al panel clínico') }}</h1>
    <p class="intro">{{ __('Datos para entrar por primera vez en Adhere.') }}</p>

    <div class="dato">
        <span class="etiqueta">{{ __('Nombre') }}</span>
        <span class="valor">{{ $usuario->name }}</span>
    </div>
    <div class="dato">
        <span class="etiqueta">{{ __('Enlace de acceso') }}</span>
        <span class="valor">{{ route('clinico.login') }}</span>
    </div>
    <div class="dato">
        <span class="etiqueta">{{ __('Usuario') }}</span>
        <span class="valor">{{ $usuario->email }}</span>
    </div>
    <div class="dato">
        <span class="etiqueta">{{ __('Contraseña temporal') }}</span>
        <span class="valor grande">{{ $password }}</span>
    </div>

    <p class="aviso">{{ __('Al entrar por primera vez, la app te pedirá cambiar esta contraseña por una tuya. No compartas esta hoja.') }}</p>
</x-layouts.impresion>

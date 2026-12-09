@props(['titulo'])

{{-- Hoja A4 para imprimir y entregar en mano. Estilos propios (sin depender del CSS de la app) para que
     la impresión sea igual en cualquier navegador. Nunca incluye datos de salud. --}}
<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <x-marca.favicon />
    <title>{{ $titulo }} · Adhere</title>
    <style>
        @page { size: A4; margin: 18mm; }
        * { box-sizing: border-box; }
        body { margin: 0; background: #EEF2F8; color: #1F2937; font: 15px/1.5 system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; }
        .hoja { max-width: 190mm; margin: 24px auto; background: #fff; padding: 18mm; border-radius: 12px; box-shadow: 0 4px 24px rgba(20, 40, 75, .12); }
        .cabecera { display: flex; align-items: center; gap: 12px; border-bottom: 3px solid #14284B; padding-bottom: 12px; }
        .cabecera img { width: 44px; height: 44px; border-radius: 10px; }
        .marca { font-size: 22px; font-weight: 800; color: #14284B; line-height: 1.1; }
        .submarca { font-size: 12px; color: #5B6472; text-transform: uppercase; letter-spacing: .06em; }
        h1 { margin: 22px 0 4px; font-size: 24px; color: #14284B; }
        .intro { margin: 0 0 18px; color: #5B6472; }
        .dato { border: 1.5px solid #D0DBE5; border-radius: 10px; padding: 10px 14px; margin: 10px 0; }
        .dato .etiqueta { display: block; font-size: 12px; font-weight: 700; color: #5B6472; text-transform: uppercase; letter-spacing: .05em; }
        .dato .valor { display: block; font-size: 18px; font-weight: 700; color: #14284B; word-break: break-all; }
        .dato .valor.grande { font-size: 30px; letter-spacing: .04em; font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; }
        .linea { display: inline-block; min-width: 70mm; border-bottom: 1px solid #5B6472; height: 1.2em; }
        ol { padding-left: 22px; margin: 8px 0; }
        ol li { margin: 6px 0; }
        .aviso { margin-top: 18px; padding: 12px 14px; border-radius: 10px; background: #FFF8E1; border: 1.5px solid #FFC72C; font-weight: 600; }
        .pie { margin-top: 26px; padding-top: 10px; border-top: 1px solid #E5EBF2; font-size: 12px; color: #5B6472; }
        .acciones { max-width: 190mm; margin: 0 auto; display: flex; justify-content: flex-end; gap: 8px; padding: 0 4px; }
        .acciones button { font: inherit; font-weight: 700; border: 0; border-radius: 999px; padding: 10px 22px; background: #14284B; color: #fff; cursor: pointer; }
        .acciones button.secundario { background: #fff; color: #14284B; border: 1.5px solid #D0DBE5; }
        @media print {
            body { background: #fff; }
            .hoja { margin: 0; padding: 0; box-shadow: none; border-radius: 0; max-width: none; }
            .acciones { display: none; }
        }
    </style>
</head>
<body>
    <div class="acciones" style="margin-top: 16px">
        <button type="button" class="secundario" onclick="window.close()">{{ __('Cerrar') }}</button>
        <button type="button" onclick="window.print()">{{ __('Imprimir') }}</button>
    </div>

    <main class="hoja">
        <div class="cabecera">
            <x-marca.logo />
            <div>
                <div class="marca">Adhere</div>
                <div class="submarca">by {{ config('adhere.autora') }}</div>
            </div>
        </div>

        {{ $slot }}

        <p class="pie">{{ __('Entregado el :fecha. Guarda esta hoja en un lugar seguro.', ['fecha' => now()->format('d/m/Y')]) }}</p>
    </main>

    <script>window.addEventListener('load', () => setTimeout(() => window.print(), 300));</script>
</body>
</html>

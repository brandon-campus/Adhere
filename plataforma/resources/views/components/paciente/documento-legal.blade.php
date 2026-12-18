{{-- Texto de una versión del aviso legal o de la política de privacidad. --}}
@props(['documento'])

<div {{ $attributes->class('space-y-3 [&_a]:underline [&_h2]:text-lg [&_h2]:font-bold [&_h3]:font-bold [&_h3]:text-navy [&_li]:ml-5 [&_li]:list-disc [&_strong]:text-navy') }}>
    {!! \Illuminate\Support\Str::markdown($documento->contenido, ['html_input' => 'strip', 'allow_unsafe_links' => false]) !!}
</div>

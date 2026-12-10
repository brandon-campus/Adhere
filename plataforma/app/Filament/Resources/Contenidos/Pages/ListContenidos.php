<?php

namespace App\Filament\Resources\Contenidos\Pages;

use App\Filament\Resources\Contenidos\ContenidoResource;
use App\Models\Enfermedad;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;

class ListContenidos extends ListRecords
{
    protected static string $resource = ContenidoResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }

    /**
     * Las enfermedades sin contenidos no tienen grupo en la tabla: se listan aquí con su enlace para crear el primero.
     */
    public function getSubheading(): string|Htmlable|null
    {
        $enfermedades = ContenidoResource::enfermedadesSinContenidos();

        if ($enfermedades->isEmpty()) {
            return null;
        }

        return new HtmlString('Sin contenidos todavía: '.$enfermedades->map(fn (Enfermedad $enfermedad): string => sprintf(
            '%s (<a href="%s" class="font-semibold text-primary-600 hover:underline">+ Nuevo contenido</a>)',
            e($enfermedad->nombre),
            e(ContenidoResource::getUrl('create', ['enfermedad' => $enfermedad->id])),
        ))->join(' · '));
    }
}

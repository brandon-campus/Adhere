<?php

namespace App\Models;

use App\Observers\ConfiguracionObserver;
use Database\Factories\ConfiguracionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Valor de configuración editable desde administración. Leer siempre a través de App\Services\Ajustes.
 */
#[ObservedBy(ConfiguracionObserver::class)]
#[Table('configuraciones', key: 'clave', keyType: 'string', incrementing: false)]
#[Fillable(['clave', 'valor'])]
class Configuracion extends Model
{
    /** @use HasFactory<ConfiguracionFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'valor' => 'json',
        ];
    }
}

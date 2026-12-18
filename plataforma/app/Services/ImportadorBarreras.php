<?php

namespace App\Services;

use App\Enums\DimensionOms;
use App\Enums\TipoNoAdherencia;
use App\Models\Barrera;
use DateTimeInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Reader\XLSX\Reader;
use OpenSpout\Writer\XLSX\Writer;
use Throwable;

/**
 * Importa barreras desde el Excel de Adhere ("Detección de barreras de OMS.xlsx"). Lee la primera hoja con
 * las columnas ID, Dimensión OMS y Sub-barrera. Las barreras nuevas se añaden; las que ya existen (mismo ID)
 * conservan lo editado en administración y solo se completan sus campos vacíos.
 */
class ImportadorBarreras
{
    /**
     * Cabeceras del Excel, en orden.
     *
     * @var array<string, string>
     */
    private const COLUMNAS = [
        'codigo' => 'ID',
        'dimension' => 'Dimensión OMS',
        'nombre' => 'Sub-barrera / Problema Específico',
        'tipo' => 'Tipo de No Adherencia',
        'frases' => 'Ejemplos de Frases en el Chat',
        'palabras' => 'Palabras Clave a Detectar',
        'recomendacion' => 'Texto de Intervención / Respuesta Automática',
    ];

    /**
     * Excel vacío con las cabeceras.
     */
    public static function plantilla(string $ruta): void
    {
        $excel = new Writer;
        $excel->openToFile($ruta);
        $excel->addRow(Row::fromValues(array_values(self::COLUMNAS)));
        $excel->close();
    }

    /**
     * @return array{creadas: int, completadas: int, sin_cambios: int, errores: list<string>}
     */
    public function importar(string $ruta): array
    {
        $resultado = ['creadas' => 0, 'completadas' => 0, 'sin_cambios' => 0, 'errores' => []];

        try {
            $filas = $this->leer($ruta);
        } catch (Throwable) {
            $resultado['errores'][] = 'No se pudo leer el archivo. Comprueba que sea un Excel .xlsx.';

            return $resultado;
        }

        if ($filas === null) {
            $resultado['errores'][] = 'Ninguna hoja tiene las columnas ID, Dimensión OMS y Sub-barrera.';

            return $resultado;
        }

        foreach ($filas as $numero => $fila) {
            try {
                $resultado[$this->importarFila($fila)]++;
            } catch (InvalidArgumentException $error) {
                $resultado['errores'][] = "Fila {$numero}: {$error->getMessage()}";
            }
        }

        return $resultado;
    }

    /**
     * Filas con datos de la primera hoja que tiene las columnas obligatorias, por número de fila. Null si no hay ninguna.
     *
     * @return array<int, array<string, mixed>>|null
     */
    private function leer(string $ruta): ?array
    {
        $excel = new Reader;
        $excel->open($ruta);

        try {
            foreach ($excel->getSheetIterator() as $hoja) {
                $cabecera = null;
                $filas = [];

                foreach ($hoja->getRowIterator() as $numero => $fila) {
                    $valores = array_map(fn (mixed $valor): mixed => $valor instanceof DateTimeInterface ? $valor : Str::trim((string) $valor), $fila->toArray());

                    if (array_filter($valores, fn (mixed $valor): bool => $valor !== '') === []) {
                        continue;
                    }

                    if ($cabecera === null) {
                        $cabecera = $this->cabecera($valores);

                        if (! isset($cabecera['codigo'], $cabecera['dimension'], $cabecera['nombre'])) {
                            continue 2;
                        }

                        continue;
                    }

                    $filas[$numero] = array_map(fn (int $posicion): mixed => $valores[$posicion] ?? '', $cabecera);
                }

                if ($cabecera !== null) {
                    return $filas;
                }
            }
        } finally {
            $excel->close();
        }

        return null;
    }

    /**
     * Posición de cada columna, reconocida por su título.
     *
     * @param  array<int, mixed>  $titulos
     * @return array<string, int>
     */
    private function cabecera(array $titulos): array
    {
        $posiciones = [];

        foreach ($titulos as $posicion => $titulo) {
            $titulo = Str::of($titulo instanceof DateTimeInterface ? '' : $titulo)->ascii()->lower();
            $campo = match (true) {
                $titulo->is(['id', 'codigo']) => 'codigo',
                $titulo->contains('dimension') => 'dimension',
                $titulo->contains(['sub-barrera', 'subbarrera']) => 'nombre',
                $titulo->contains('no adherencia') => 'tipo',
                $titulo->contains('frases') => 'frases',
                $titulo->contains('palabras') => 'palabras',
                $titulo->contains('intervencion') => 'recomendacion',
                default => null,
            };

            if ($campo !== null) {
                $posiciones[$campo] ??= $posicion;
            }
        }

        return $posiciones;
    }

    /**
     * @param  array<string, mixed>  $fila
     * @return 'creadas'|'completadas'|'sin_cambios'
     */
    private function importarFila(array $fila): string
    {
        if (collect($fila)->contains(fn (mixed $valor): bool => $valor instanceof DateTimeInterface)) {
            throw new InvalidArgumentException('Excel convirtió un valor en fecha. Pon la columna ID en formato Texto.');
        }

        $codigo = $fila['codigo'];
        $nombre = $fila['nombre'];

        if ($codigo === '' || $nombre === '') {
            throw new InvalidArgumentException('el ID y la sub-barrera son obligatorios.');
        }

        if (mb_strlen($codigo) > 20 || mb_strlen($nombre) > 120) {
            throw new InvalidArgumentException('el ID admite 20 caracteres y la sub-barrera, 120.');
        }

        $dimension = DimensionOms::desdeTexto($fila['dimension'])
            ?? throw new InvalidArgumentException("dimensión OMS desconocida: «{$fila['dimension']}».");
        $tipo = $this->tipo($fila['tipo'] ?? '');
        $recomendacion = $fila['recomendacion'] ?? '';
        $detalle = array_filter([
            'tipo_no_adherencia' => $tipo,
            'frases_ejemplo' => $fila['frases'] ?? '',
            'palabras_clave' => $fila['palabras'] ?? '',
        ], filled(...));

        return DB::transaction(function () use ($codigo, $nombre, $dimension, $recomendacion, $detalle): string {
            $barrera = Barrera::query()->where('codigo', $codigo)->first();

            if ($barrera !== null) {
                if ($this->normalizar($barrera->nombreClinico()) !== $this->normalizar($nombre)) {
                    throw new InvalidArgumentException("el ID {$codigo} ya es de «{$barrera->nombreClinico()}». No se ha cambiado.");
                }

                foreach ($detalle as $campo => $valor) {
                    $barrera->{$campo} ??= $valor;
                }

                if ($recomendacion !== '' && blank($barrera->getTranslation('recomendacion', 'es', false))) {
                    $barrera->setTranslation('recomendacion', 'es', $recomendacion);
                }

                $cambia = $barrera->isDirty();
                $barrera->save();

                return $cambia ? 'completadas' : 'sin_cambios';
            }

            $mismoNombre = Barrera::query()->where('activa', true)->get()
                ->first(fn (Barrera $otra): bool => $this->normalizar($otra->nombreClinico()) === $this->normalizar($nombre));

            if ($mismoNombre !== null) {
                throw new InvalidArgumentException("«{$nombre}» ya existe con otro ID ({$mismoNombre->codigo}).");
            }

            Barrera::query()->create([
                ...$detalle,
                'slug' => $this->slug($nombre, $codigo),
                'codigo' => $codigo,
                'nombre' => $nombre,
                'dimension_oms' => $dimension,
                'texto' => ['es' => $nombre],
                'recomendacion' => $recomendacion === '' ? null : ['es' => $recomendacion],
                // Sin menú: no se ofrece en "¿Por qué no la has tomado?" hasta que se decida en administración.
                'menu' => null,
                'orden' => (int) Barrera::query()->max('orden') + 1,
                'activa' => true,
            ]);

            return 'creadas';
        });
    }

    private function tipo(string $texto): ?TipoNoAdherencia
    {
        return match ($this->normalizar($texto)) {
            '' => null,
            'intencional' => TipoNoAdherencia::Intencional,
            'no intencional' => TipoNoAdherencia::NoIntencional,
            default => throw new InvalidArgumentException("tipo de no adherencia desconocido: «{$texto}». Valores posibles: Intencional o No intencional."),
        };
    }

    private function slug(string $nombre, string $codigo): string
    {
        $slug = trim(Str::limit(Str::slug($nombre), 45, ''), '-') ?: 'barrera';

        return Barrera::query()->where('slug', $slug)->exists() ? $slug.'-'.Str::slug(str_replace('.', '-', $codigo)) : $slug;
    }

    private function normalizar(string $texto): string
    {
        return Str::of($texto)->ascii()->lower()->squish()->toString();
    }
}

<?php

namespace App\Services;

use App\Models\Enfermedad;
use App\Models\Farmaco;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Importa la biblioteca de fármacos desde un CSV (PRD §5.10). Acepta el separador
 * ";" (Excel en castellano) o ",". Un fármaco existente (mismo nombre comercial,
 * principio activo y concentración) se actualiza; si no, se crea.
 *
 * Columnas: nombre_comercial, principio_activo, concentracion, unidades (separadas por "|"),
 * enfermedades (slugs separados por "|"), un campo por idioma de cada texto traducible
 * (para_que_sirve_es, para_que_sirve_ca, ...), fuente y revisado_at (AAAA-MM-DD).
 */
class ImportadorFarmacos
{
    /**
     * Columnas de la plantilla, en orden.
     *
     * @return list<string>
     */
    public static function columnas(): array
    {
        $traducibles = collect((new Farmaco)->getTranslatableAttributes())
            ->flatMap(fn (string $campo): array => array_map(fn (string $idioma): string => "{$campo}_{$idioma}", config('adhere.idiomas')));

        return ['nombre_comercial', 'principio_activo', 'concentracion', 'unidades', 'enfermedades', ...$traducibles, 'fuente', 'revisado_at'];
    }

    /**
     * Contenido de la plantilla CSV (cabecera y una fila de ejemplo [DEMO]).
     */
    public static function plantilla(): string
    {
        $columnas = self::columnas();
        $ejemplo = array_fill_keys($columnas, '');
        $ejemplo['nombre_comercial'] = '[DEMO] Enalapril';
        $ejemplo['principio_activo'] = 'Enalapril';
        $ejemplo['concentracion'] = '10 mg';
        $ejemplo['unidades'] = 'comprimido';
        $ejemplo['enfermedades'] = 'hipertension';
        $ejemplo['para_que_sirve_es'] = '[DEMO] Texto pendiente de validar por Adhere.';
        $ejemplo['revisado_at'] = now()->toDateString();

        $salida = fopen('php://temp', 'r+');
        fwrite($salida, "\u{FEFF}");
        fputcsv($salida, $columnas, ';', escape: '');
        fputcsv($salida, array_values($ejemplo), ';', escape: '');
        rewind($salida);

        return stream_get_contents($salida);
    }

    /**
     * @return array{creados: int, actualizados: int, errores: list<string>}
     */
    public function importar(string $ruta): array
    {
        $resultado = ['creados' => 0, 'actualizados' => 0, 'errores' => []];
        $archivo = fopen($ruta, 'r');

        $primeraLinea = (string) fgets($archivo);
        $separador = substr_count($primeraLinea, ';') >= substr_count($primeraLinea, ',') ? ';' : ',';
        $cabecera = array_map(
            fn (string $columna): string => mb_strtolower(trim($columna)),
            str_getcsv(ltrim($primeraLinea, "\u{FEFF}"), $separador, escape: ''),
        );

        $faltan = array_diff(['nombre_comercial', 'principio_activo'], $cabecera);
        if ($faltan !== []) {
            fclose($archivo);
            $resultado['errores'][] = 'Faltan columnas obligatorias: '.implode(', ', $faltan).'.';

            return $resultado;
        }

        $enfermedades = Enfermedad::query()->pluck('id', 'slug');
        $unidadesValidas = config('adhere.unidades');
        $numero = 1;

        while (($valores = fgetcsv($archivo, separator: $separador, escape: '')) !== false) {
            $numero++;

            if ($valores === [null] || trim(implode('', $valores)) === '') {
                continue;
            }

            $fila = array_combine($cabecera, array_pad(array_slice($valores, 0, count($cabecera)), count($cabecera), ''));
            $fila = array_map(fn (?string $valor): string => trim((string) $valor), $fila);

            try {
                $this->importarFila($fila, $enfermedades->all(), $unidadesValidas, $resultado);
            } catch (Throwable $error) {
                $resultado['errores'][] = "Fila {$numero}: {$error->getMessage()}";
            }
        }

        fclose($archivo);

        return $resultado;
    }

    /**
     * @param  array<string, string>  $fila
     * @param  array<string, int>  $enfermedades
     * @param  list<string>  $unidadesValidas
     * @param  array{creados: int, actualizados: int, errores: list<string>}  $resultado
     */
    private function importarFila(array $fila, array $enfermedades, array $unidadesValidas, array &$resultado): void
    {
        if ($fila['nombre_comercial'] === '' || $fila['principio_activo'] === '') {
            throw new \InvalidArgumentException('el nombre comercial y el principio activo son obligatorios.');
        }

        $unidades = $this->lista($fila['unidades'] ?? '') ?: ['comprimido'];
        $desconocidas = array_diff($unidades, $unidadesValidas);
        if ($desconocidas !== []) {
            throw new \InvalidArgumentException('unidad desconocida: '.implode(', ', $desconocidas).'. Valores posibles: '.implode(', ', $unidadesValidas).'.');
        }

        $slugs = $this->lista($fila['enfermedades'] ?? '');
        $desconocidas = array_diff($slugs, array_keys($enfermedades));
        if ($desconocidas !== []) {
            throw new \InvalidArgumentException('enfermedad desconocida: '.implode(', ', $desconocidas).'.');
        }

        $revisadoAt = null;
        if (($fila['revisado_at'] ?? '') !== '') {
            if (! preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $fila['revisado_at'], $partes) || ! checkdate((int) $partes[2], (int) $partes[3], (int) $partes[1])) {
                throw new \InvalidArgumentException('la fecha de revisión debe tener el formato AAAA-MM-DD.');
            }
            $revisadoAt = CarbonImmutable::createFromFormat('!Y-m-d', $fila['revisado_at']);
        }

        $concentracion = ($fila['concentracion'] ?? '') !== '' ? $fila['concentracion'] : null;

        DB::transaction(function () use ($fila, $unidades, $slugs, $enfermedades, $revisadoAt, $concentracion, &$resultado): void {
            $farmaco = Farmaco::query()
                ->where('nombre_comercial', $fila['nombre_comercial'])
                ->where('principio_activo', $fila['principio_activo'])
                ->where('concentracion', $concentracion)
                ->first() ?? new Farmaco;

            $nuevo = ! $farmaco->exists;

            $farmaco->fill([
                'nombre_comercial' => $fila['nombre_comercial'],
                'principio_activo' => $fila['principio_activo'],
                'concentracion' => $concentracion,
                'unidades' => $unidades,
                'fuente' => ($fila['fuente'] ?? '') !== '' ? $fila['fuente'] : $farmaco->fuente,
                'revisado_at' => $revisadoAt ?? $farmaco->revisado_at,
                'pendiente_revision' => false,
                'activo' => $nuevo ? true : $farmaco->activo,
            ]);

            foreach ($farmaco->getTranslatableAttributes() as $campo) {
                foreach (config('adhere.idiomas') as $idioma) {
                    $valor = $fila["{$campo}_{$idioma}"] ?? '';
                    if ($valor !== '') {
                        $farmaco->setTranslation($campo, $idioma, $valor);
                    }
                }
            }

            $farmaco->save();

            if ($slugs !== []) {
                $farmaco->enfermedades()->sync(array_map(fn (string $slug): int => $enfermedades[$slug], $slugs));
            }

            $resultado[$nuevo ? 'creados' : 'actualizados']++;
        });
    }

    /**
     * @return list<string>
     */
    private function lista(string $valor): array
    {
        return array_values(array_filter(array_map(fn (string $item): string => mb_strtolower(trim($item)), explode('|', $valor))));
    }
}

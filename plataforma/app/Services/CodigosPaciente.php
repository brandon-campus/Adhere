<?php

namespace App\Services;

use App\Models\Centro;
use App\Models\Paciente;
use RuntimeException;

/**
 * Códigos de paciente PAC-{CENTRO}-NNN. El número se elige al azar entre los libres
 * del centro para que no se pueda deducir cuántos pacientes hay ni adivinar el siguiente.
 */
class CodigosPaciente
{
    public function sugerir(Centro $centro): string
    {
        $prefijo = "PAC-{$centro->codigo}-";
        $usados = Paciente::query()
            ->where('codigo', 'like', $prefijo.'%')
            ->pluck('codigo')
            ->map(fn (string $codigo): int => (int) substr($codigo, -3))
            ->flip();

        $libres = collect(range(1, 999))->reject(fn (int $n): bool => $usados->has($n));

        if ($libres->isEmpty()) {
            throw new RuntimeException("No quedan códigos libres para el centro {$centro->codigo}.");
        }

        return $prefijo.str_pad((string) $libres->random(), 3, '0', STR_PAD_LEFT);
    }

    /**
     * Expresión regular de los códigos válidos para un centro.
     */
    public function patron(Centro $centro): string
    {
        return '/^PAC-'.preg_quote($centro->codigo, '/').'-\d{3}$/';
    }
}

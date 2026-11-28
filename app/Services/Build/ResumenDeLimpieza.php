<?php

namespace App\Services\Build;

/**
 * Lo que dejó una limpieza, para poder contarlo sin volver a mirar el disco.
 *
 * Guarda el tamaño de cada archivo porque se mide antes de borrarlo: después
 * ya no hay a quién preguntarle.
 */
final class ResumenDeLimpieza
{
    /**
     * @param  array<int, array{ruta: string, bytes: int, motivo: string}>  $borradas
     * @param  array<int, string>  $fallidas  Las que el sistema de archivos no dejó borrar.
     */
    public function __construct(
        public readonly array $borradas = [],
        public readonly array $fallidas = [],
    ) {}

    public function archivos(): int
    {
        return count($this->borradas);
    }

    public function bytes(): int
    {
        return (int) array_sum(array_column($this->borradas, 'bytes'));
    }

    public function hayAlgo(): bool
    {
        return $this->borradas !== [] || $this->fallidas !== [];
    }

    public function mas(self $otro): self
    {
        return new self(
            [...$this->borradas, ...$otro->borradas],
            [...$this->fallidas, ...$otro->fallidas],
        );
    }
}

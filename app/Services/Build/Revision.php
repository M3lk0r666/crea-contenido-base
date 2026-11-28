<?php

namespace App\Services\Build;

/**
 * El resultado de revisar un documento antes de entregarlo.
 *
 * Se separan dos cosas que no se deben mezclar: lo que impide construir y lo
 * que solo conviene saber. Quien entrega necesita distinguirlas de un vistazo.
 */
class Revision
{
    /**
     * @param  array<int, string>  $impedimentos  hay que resolverlos para construir
     * @param  array<int, string>  $advertencias  se puede construir, pero conviene revisarlas
     * @param  array<string, int>  $resumen       páginas, imágenes y adjuntos que llevará
     */
    public function __construct(
        public readonly array $impedimentos = [],
        public readonly array $advertencias = [],
        public readonly array $resumen = [],
    ) {}

    public function sePuedeConstruir(): bool
    {
        return $this->impedimentos === [];
    }

    public function tieneAdvertencias(): bool
    {
        return $this->advertencias !== [];
    }

    public function todoEnOrden(): bool
    {
        return $this->sePuedeConstruir() && ! $this->tieneAdvertencias();
    }
}

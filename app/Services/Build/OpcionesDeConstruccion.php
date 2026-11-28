<?php

namespace App\Services\Build;

use App\Enums\OutputMode;

/** Lo que se decide al presionar Construir. */
class OpcionesDeConstruccion
{
    public function __construct(
        public readonly OutputMode $modo,

        /** Reducir las capturas grandes para que el archivo no pese de más. */
        public readonly bool $comprimirImagenes = false,

        /** Ancho al que se reducen cuando se comprime. */
        public readonly int $anchoMaximo = 1600,
    ) {}

    public function anchoEfectivo(): ?int
    {
        return $this->comprimirImagenes ? $this->anchoMaximo : null;
    }
}

<?php

namespace App\Services\Documento;

/**
 * Cómo se arma el documento. La vista previa y el archivo entregado usan el
 * mismo armador; lo que cambia es esto.
 */
class OpcionesDeArmado
{
    public function __construct(
        /** Incluir las páginas en borrador (solo tiene sentido en la vista previa). */
        public readonly bool $incluirBorradores = false,

        /** Dónde está cada imagen: 'url' para el navegador, 'incrustada' o 'carpeta' al entregar. */
        public readonly string $imagenes = 'url',

        /** Marca que es una vista previa: muestra el aviso y los borradores señalados. */
        public readonly bool $vistaPrevia = false,

        /** Si se indica, las imágenes más anchas se reducen a esta medida al entregar. */
        public readonly ?int $anchoMaximoImagen = null,
    ) {}

    public static function paraVistaPrevia(bool $incluirBorradores = true): self
    {
        return new self(
            incluirBorradores: $incluirBorradores,
            imagenes: 'url',
            vistaPrevia: true,
        );
    }
}

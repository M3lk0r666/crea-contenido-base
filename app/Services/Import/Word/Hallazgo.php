<?php

namespace App\Services\Import\Word;

/** Algo que revisar en el documento antes de importarlo. */
class Hallazgo
{
    public function __construct(
        /** error = impide importar · aviso = se importa pero se pierde algo · sugerencia = mejora */
        public readonly string $nivel,
        public readonly string $mensaje,
        /** El texto donde está, para poder buscarlo en Word. */
        public readonly ?string $donde = null,
        /** Número de párrafo dentro del documento, para ubicarlo. */
        public readonly ?int $posicion = null,
        /** El total de párrafos, para dar idea de qué tan adelante está. */
        public readonly ?int $deCuantos = null,
    ) {}

    /** «párrafo 118 de 252», o null si no se sabe. */
    public function ubicacion(): ?string
    {
        if ($this->posicion === null) {
            return null;
        }

        return 'párrafo '.$this->posicion.($this->deCuantos ? ' de '.$this->deCuantos : '');
    }

    public function impideImportar(): bool
    {
        return $this->nivel === 'error';
    }
}

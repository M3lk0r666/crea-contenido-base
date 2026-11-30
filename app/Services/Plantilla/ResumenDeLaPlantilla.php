<?php

namespace App\Services\Plantilla;

/**
 * Qué dejó la plantilla al aplicarse.
 *
 * Existe para que quien la llama pueda decir algo concreto —«3 secciones y 6
 * páginas»— en vez de un «listo» que no dice nada, y para distinguir el caso
 * de «no se aplicó» del de «se aplicó y quedó vacía».
 */
class ResumenDeLaPlantilla
{
    public function __construct(
        public readonly bool $aplicada,
        public readonly int $secciones = 0,
        public readonly int $paginas = 0,
        public readonly int $imagenes = 0,

        /** Por qué no se aplicó, cuando no se aplicó. */
        public readonly ?string $motivo = null,
    ) {}

    public static function noAplicada(string $motivo): self
    {
        return new self(aplicada: false, motivo: $motivo);
    }

    /** Una línea para el aviso de pantalla. */
    public function resumen(): string
    {
        if (! $this->aplicada) {
            return (string) $this->motivo;
        }

        return $this->secciones.' '.($this->secciones === 1 ? 'sección' : 'secciones')
            .' y '.$this->paginas.' '.($this->paginas === 1 ? 'página' : 'páginas').' de ejemplo.';
    }
}

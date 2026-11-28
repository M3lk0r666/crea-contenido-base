<?php

namespace App\Services\Markdown;

/**
 * Lo que produce el motor al convertir una página: el HTML y lo que se
 * encontró en el camino (imágenes, enlaces internos y avisos).
 */
class ResultadoRender
{
    /**
     * @param  array<int, string>  $imagenes      rutas tal como vienen en el Markdown
     * @param  array<int, string>  $enlaces       referencias "seccion/pagina"
     * @param  array<int, string>  $avisos        problemas que debe ver quien edita
     * @param  array<int, string>  $adjuntos      archivos enlazados (PDF y demás)
     */
    public function __construct(
        public readonly string $html,
        public readonly array $imagenes = [],
        public readonly array $enlaces = [],
        public readonly array $avisos = [],
        public readonly array $adjuntos = [],
    ) {}

    public function tieneAvisos(): bool
    {
        return $this->avisos !== [];
    }
}

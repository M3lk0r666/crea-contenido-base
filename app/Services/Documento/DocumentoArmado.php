<?php

namespace App\Services\Documento;

use App\Models\Media;
use App\Models\Project;
use App\Services\Estilo\Estilo;

/** El documento listo para mostrarse o guardarse en un archivo. */
class DocumentoArmado
{
    /**
     * @param  array<int, array<string, mixed>>  $secciones
     * @param  array<int, string>  $avisos
     * @param  array<string, Media>  $medios  archivos a copiar cuando se entrega como carpeta
     */
    public function __construct(
        public readonly Project $proyecto,
        public readonly array $secciones,
        public readonly int $totalPaginas,
        public readonly array $avisos,
        public readonly OpcionesDeArmado $opciones,
        public readonly array $medios = [],

        /** Logo de la empresa que entrega; listo para usarse en el <img>. */
        public readonly ?string $logoIzquierdo = null,

        /** Logo del cliente. */
        public readonly ?string $logoDerecho = null,

        /** Última línea de cada página. */
        public readonly string $pie = '',

        /** Colores y tipografía con los que se dibuja. */
        /** La tipografía elegida, o null para la que traiga el estilo. */
        public readonly ?string $tipografia = null,

        /** Maquetación, componentes e iconos. Distinto del tema. */
        public readonly ?Estilo $estilo = null,

        /** Título y subtítulo con las variables ya resueltas. */
        public readonly ?string $titulo = null,
        public readonly ?string $subtitulo = null,
    ) {}

    public function titulo(): string
    {
        return $this->titulo ?? $this->proyecto->name;
    }

    public function subtitulo(): string
    {
        return (string) ($this->subtitulo ?? $this->proyecto->subtitle);
    }

    public function esVistaPrevia(): bool
    {
        return $this->opciones->vistaPrevia;
    }

    public function incluyeBorradores(): bool
    {
        return $this->opciones->incluirBorradores;
    }

    public function estaVacio(): bool
    {
        return $this->totalPaginas === 0;
    }

    public function tieneAvisos(): bool
    {
        return $this->avisos !== [];
    }

    /** Lo que viaja como JSON dentro del documento, para el menú y el buscador. */
    public function datos(): array
    {
        return [
            'titulo' => $this->titulo(),
            'subtitulo' => $this->subtitulo(),
            'version' => $this->proyecto->version,
            'pie' => $this->pie,
            'generado' => now()->format('d/m/Y'),
            'vista_previa' => $this->opciones->vistaPrevia,
            'secciones' => $this->secciones,
        ];
    }
}

<?php

namespace App\Services\Paquete;

use App\Models\Client;
use App\Services\Estilo\Estilo;
use App\Services\Documento\DocumentoArmado;

/**
 * Varios documentos de un cliente en un solo entregable.
 *
 * El cliente abre un archivo y se mueve por todo lo que le entregamos, sin
 * tener que adivinar en cuál de tres manuales está lo que busca.
 */
class PaqueteArmado
{
    /**
     * @param  array<int, DocumentoArmado>  $documentos
     * @param  array<int, string>  $avisos
     */
    public function __construct(
        public readonly Client $cliente,
        public readonly array $documentos,
        public readonly ?string $tipografia = null,
        public readonly ?Estilo $estilo = null,
        public readonly ?string $logoIzquierdo = null,
        public readonly ?string $logoDerecho = null,
        public readonly string $pie = '',
        public readonly array $avisos = [],
    ) {}

    /** Un paquete siempre es el archivo final: no hay vista previa de paquete. */
    public function esVistaPrevia(): bool
    {
        return false;
    }

    public function incluyeBorradores(): bool
    {
        return false;
    }

    public function estaVacio(): bool
    {
        return $this->totalPaginas() === 0;
    }

    public function totalPaginas(): int
    {
        return array_sum(array_map(fn (DocumentoArmado $d) => $d->totalPaginas, $this->documentos));
    }

    public function totalDocumentos(): int
    {
        return count($this->documentos);
    }

    public function titulo(): string
    {
        return $this->cliente->name;
    }

    public function subtitulo(): string
    {
        $cuantos = $this->totalDocumentos();

        return $cuantos === 1
            ? $this->documentos[0]->titulo()
            : "{$cuantos} documentos · {$this->totalPaginas()} páginas";
    }

    /** Lo que viaja como JSON dentro del archivo. */
    public function datos(): array
    {
        return [
            'titulo' => $this->titulo(),
            'subtitulo' => $this->subtitulo(),
            'pie' => $this->pie,
            'generado' => now()->format('d/m/Y'),
            'vista_previa' => false,
            'documentos' => array_map(
                fn (DocumentoArmado $documento) => [
                    'id' => $documento->proyecto->slug,
                    'nombre' => $documento->titulo(),
                    'descripcion' => $documento->subtitulo(),
                    'version' => $documento->proyecto->version,
                    'paginas' => $documento->totalPaginas,
                    'secciones' => $documento->secciones,
                ],
                $this->documentos
            ),
        ];
    }
}

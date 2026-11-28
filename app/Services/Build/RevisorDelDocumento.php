<?php

namespace App\Services\Build;

use App\Enums\PageStatus;
use App\Models\PageComment;
use App\Models\Project;
use App\Services\Documento\ArmadorDeDocumento;
use App\Services\Documento\DocumentoArmado;
use App\Services\Documento\OpcionesDeArmado;

/**
 * Revisa el documento antes de construirlo y dice qué se va a entregar.
 *
 * Trabaja sobre el documento ya armado sin borradores, que es exactamente lo
 * que recibirá el cliente: así no se avisa de problemas en páginas que no van
 * a salir, ni se callan los de las que sí.
 */
class RevisorDelDocumento
{
    public function __construct(private readonly ArmadorDeDocumento $armador) {}

    public function revisar(Project $project): Revision
    {
        return $this->deDocumento(
            $this->armador->armar($project, new OpcionesDeArmado),
            $project
        );
    }

    public function deDocumento(DocumentoArmado $documento, Project $project): Revision
    {
        $impedimentos = [];

        if ($documento->estaVacio()) {
            $impedimentos[] = 'El documento no tiene ninguna página publicada. '
                .'Publica al menos una o no habrá nada que entregar.';
        }

        $advertencias = $documento->avisos;

        $borradores = $project->pages()->where('pages.status', PageStatus::Borrador)->count();

        if ($borradores > 0) {
            $advertencias[] = $borradores === 1
                ? 'Hay 1 página en borrador: no se incluirá en el archivo.'
                : "Hay {$borradores} páginas en borrador: no se incluirán en el archivo.";
        }

        $notas = PageComment::whereNull('resolved_at')
            ->whereIn('page_id', $project->pages()->select('pages.id'))
            ->count();

        if ($notas > 0) {
            $advertencias[] = $notas === 1
                ? 'Hay 1 nota de revisión sin resolver.'
                : "Hay {$notas} notas de revisión sin resolver.";
        }

        $enPreparacion = collect($documento->secciones)->where('activa', false)->count();

        if ($enPreparacion > 0) {
            $advertencias[] = $enPreparacion === 1
                ? 'Hay 1 sección en preparación: se anuncia, pero sin contenido.'
                : "Hay {$enPreparacion} secciones en preparación: se anuncian, pero sin contenido.";
        }

        return new Revision(
            impedimentos: $impedimentos,
            advertencias: array_values(array_unique($advertencias)),
            resumen: $this->resumen($documento),
        );
    }

    /** @return array<string, int> */
    private function resumen(DocumentoArmado $documento): array
    {
        $imagenes = 0;
        $adjuntos = 0;

        foreach ($documento->secciones as $seccion) {
            foreach ($seccion['paginas'] as $pagina) {
                $imagenes += substr_count($pagina['html'], '<img ');
                $adjuntos += substr_count($pagina['html'], 'download=');
            }
        }

        return [
            'secciones' => count($documento->secciones),
            'paginas' => $documento->totalPaginas,
            'imagenes' => $imagenes,
            'adjuntos' => $adjuntos,
        ];
    }
}

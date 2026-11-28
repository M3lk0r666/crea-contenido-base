<?php

namespace App\Services\Estado;

use App\Enums\PageStatus;
use App\Models\Media;
use App\Models\PageComment;
use App\Models\Project;

/**
 * Qué le falta al documento para estar listo.
 *
 * No son estadísticas por curiosidad: cada número es algo que alguien tiene
 * que hacer. Por eso se cuentan huecos (páginas sin resumen, sin capturas)
 * y no solo totales.
 */
class EstadoDelContenido
{
    /** @return array<string, mixed> */
    public function de(Project $project): array
    {
        $paginas = $project->pages()->get([
            'pages.id', 'pages.title', 'pages.summary', 'pages.tags',
            'pages.body_md', 'pages.status', 'pages.reviewed_at', 'pages.section_id',
        ]);

        $sinResumen = $paginas->filter(fn ($p) => blank($p->summary));
        $sinEtiquetas = $paginas->filter(fn ($p) => $p->etiquetas() === []);
        $sinCapturas = $paginas->filter(fn ($p) => ! str_contains((string) $p->body_md, '!['));
        $vacias = $paginas->filter(fn ($p) => trim((string) $p->body_md) === '');
        $borradores = $paginas->filter(fn ($p) => $p->status === PageStatus::Borrador);

        return [
            'secciones' => $project->sections()->count(),
            'paginas' => $paginas->count(),
            'publicadas' => $paginas->count() - $borradores->count(),
            'borradores' => $borradores->count(),
            'palabras' => $paginas->sum(fn ($p) => str_word_count(strip_tags((string) $p->body_md))),
            'imagenes' => Media::where('project_id', $project->id)->where('kind', Media::IMAGEN)->count(),
            'adjuntos' => Media::where('project_id', $project->id)->where('kind', Media::DOCUMENTO)->count(),
            'notas_pendientes' => PageComment::whereNull('resolved_at')
                ->whereIn('page_id', $paginas->pluck('id'))
                ->count(),

            // Lo que hay que atender, con las páginas a mano para ir a ellas.
            'pendientes' => array_values(array_filter([
                $this->hueco('Sin resumen', $sinResumen, 'El resumen se muestra bajo el título y en los resultados de búsqueda.'),
                $this->hueco('Sin etiquetas', $sinEtiquetas, 'Sin etiquetas, el buscador del documento solo encuentra por el texto.'),
                $this->hueco('Sin capturas', $sinCapturas, 'Un procedimiento sin imagen es más difícil de seguir.'),
                $this->hueco('Vacías', $vacias, 'Tienen título pero todavía no tienen contenido.'),
            ])),
        ];
    }

    /**
     * @param  \Illuminate\Support\Collection<int, \App\Models\Page>  $paginas
     * @return array<string, mixed>|null
     */
    private function hueco(string $titulo, $paginas, string $porque): ?array
    {
        if ($paginas->isEmpty()) {
            return null;
        }

        return [
            'titulo' => $titulo,
            'porque' => $porque,
            'total' => $paginas->count(),
            'ejemplos' => $paginas->take(5)->map(fn ($p) => ['id' => $p->id, 'titulo' => $p->title])->values()->all(),
        ];
    }
}

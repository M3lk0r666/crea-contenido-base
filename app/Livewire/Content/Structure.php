<?php

namespace App\Livewire\Content;

use App\Models\Category;
use App\Models\Page;
use App\Models\Project;
use App\Models\Section;
use App\Services\Duplicar\Duplicador;
use Livewire\Attributes\On;
use Livewire\Component;
use WireUi\Traits\WireUiActions;

/**
 * Índice del documento: secciones, categorías y páginas en el orden
 * en que las verá el cliente. El orden se cambia arrastrando.
 */
class Structure extends Component
{
    use WireUiActions;

    public Project $project;

    public function mount(Project $project): void
    {
        $this->authorize('view', $project);
        $this->project = $project;
    }

    /** Reordena un grupo de hermanos. Llega desde SortableJS. */
    #[On('reordenar')]
    public function reordenar(string $tipo, ?string $padre, array $ids): void
    {
        $this->authorize('editContent', $this->project);

        $modelo = match ($tipo) {
            'seccion' => Section::where('project_id', $this->project->id)->first(),
            'categoria' => Category::where('section_id', (int) $padre)->first(),
            'pagina' => Page::where('category_id', (int) $padre)->first(),
            default => null,
        };

        if (! $modelo) {
            return;
        }

        // Solo se tocan los hermanos del grupo indicado.
        $modelo->reordenarHermanos($ids);

        $this->notification()->success('Orden actualizado');
    }

    #[On('contenido-actualizado')]
    public function refrescar(): void
    {
        $this->project->refresh();
    }

    public function confirmarEliminarSeccion(int $id): void
    {
        $seccion = Section::withCount('pages')->findOrFail($id);
        $this->authorize('delete', $seccion);

        $this->dialog()->confirm([
            'title' => "¿Eliminar la sección «{$seccion->name}»?",
            'description' => $seccion->pages_count > 0
                ? "Se borrarán también sus {$seccion->pages_count} página(s)."
                : 'La sección está vacía.',
            'icon' => 'error', // destructivo en rojo (R-39)
            'accept' => ['label' => 'Sí, eliminar', 'color' => 'negative', 'method' => 'eliminarSeccion', 'params' => $id],
            'reject' => ['label' => 'Cancelar'],
        ]);
    }

    public function eliminarSeccion(int $id): void
    {
        $seccion = Section::findOrFail($id);
        $this->authorize('delete', $seccion);
        $nombre = $seccion->name;
        $seccion->delete();

        $this->notification()->success('Sección eliminada', $nombre);
    }

    public function confirmarEliminarCategoria(int $id): void
    {
        $categoria = Category::withCount('pages')->findOrFail($id);
        $this->authorize('delete', $categoria);

        $this->dialog()->confirm([
            'title' => "¿Eliminar la categoría «{$categoria->name}»?",
            'description' => $categoria->pages_count > 0
                ? "Sus {$categoria->pages_count} página(s) quedarán sin categoría, no se borran."
                : 'La categoría está vacía.',
            'icon' => 'error', // destructivo en rojo (R-39)
            'accept' => ['label' => 'Sí, eliminar', 'color' => 'negative', 'method' => 'eliminarCategoria', 'params' => $id],
            'reject' => ['label' => 'Cancelar'],
        ]);
    }

    public function eliminarCategoria(int $id): void
    {
        $categoria = Category::findOrFail($id);
        $this->authorize('delete', $categoria);
        $nombre = $categoria->name;
        $categoria->delete();

        $this->notification()->success('Categoría eliminada', $nombre);
    }

    public function confirmarEliminarPagina(int $id): void
    {
        $pagina = Page::findOrFail($id);
        $this->authorize('delete', $pagina);

        $this->dialog()->confirm([
            'title' => "¿Eliminar «{$pagina->title}»?",
            'description' => 'Se borra la página con su contenido. Revisa antes si otras páginas la enlazan.',
            'icon' => 'error', // destructivo en rojo (R-39)
            'accept' => ['label' => 'Sí, eliminar', 'color' => 'negative', 'method' => 'eliminarPagina', 'params' => $id],
            'reject' => ['label' => 'Cancelar'],
        ]);
    }

    public function eliminarPagina(int $id): void
    {
        $pagina = Page::findOrFail($id);
        $this->authorize('delete', $pagina);
        $titulo = $pagina->title;
        $pagina->delete();

        $this->notification()->success('Página eliminada', $titulo);
    }

    /** Duplica una sección con sus categorías y páginas, dentro del proyecto. */
    public function duplicarSeccion(int $id, Duplicador $duplicador): void
    {
        $seccion = Section::where('project_id', $this->project->id)->findOrFail($id);
        $this->authorize('create', Section::class);

        $copia = $duplicador->seccion($seccion);

        $this->refrescar();
        $this->notification()->success('Sección duplicada', "Se creó «{$copia->name}».");
    }

    /** Duplica una página dentro de su misma sección. */
    public function duplicarPagina(int $id, Duplicador $duplicador): void
    {
        $pagina = Page::whereHas('section', fn ($q) => $q->where('project_id', $this->project->id))
            ->findOrFail($id);

        $this->authorize('create', Page::class);

        $copia = $duplicador->pagina($pagina);

        $this->refrescar();
        $this->notification()->success('Página duplicada', "Se creó «{$copia->title}».");
    }

    public function render()
    {
        $secciones = $this->project->sections()
            ->with([
                'categories.pages' => fn ($q) => $q->orderBy('position')->orderBy('id'),
                'pages' => fn ($q) => $q->whereNull('category_id')->orderBy('position')->orderBy('id'),
            ])
            ->withCount('pages')
            ->get();

        // Todas las páginas, para los filtros de la barra (se filtra en el navegador).
        $paginas = $secciones->flatMap(fn ($s) => $s->categories->flatMap->pages->concat($s->pages));

        return view('livewire.content.structure', [
            'secciones' => $secciones,
            'sinCapturas' => $paginas->filter(fn ($p) => ! str_contains((string) $p->body_md, '!['))->count(),
            'totalPaginas' => $secciones->sum('pages_count'),
            'borradores' => Page::whereIn('section_id', $secciones->pluck('id'))
                ->where('status', 'borrador')
                ->count(),
        ]);
    }
}

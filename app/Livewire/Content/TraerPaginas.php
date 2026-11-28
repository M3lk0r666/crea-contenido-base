<?php

namespace App\Livewire\Content;

use App\Models\Page;
use App\Models\Project;
use App\Models\Section;
use App\Services\Duplicar\Duplicador;
use Livewire\Attributes\On;
use Livewire\Component;
use WireUi\Traits\WireUiActions;

/**
 * Traer páginas ya escritas de otro documento.
 *
 * Lo normal es que un procedimiento sirva igual para otro cliente: en vez de
 * copiarlo a mano, se elige y se trae con sus imágenes.
 */
class TraerPaginas extends Component
{
    use WireUiActions;

    public Project $project;

    public bool $abierto = false;

    public ?int $sectionId = null;

    public string $nombreSeccion = '';

    public ?int $proyectoOrigen = null;

    public string $buscar = '';

    /** @var array<int, int> */
    public array $elegidas = [];

    public function mount(Project $project): void
    {
        $this->project = $project;
    }

    #[On('paginas-traer')]
    public function abrir(int $sectionId): void
    {
        $seccion = Section::where('project_id', $this->project->id)->findOrFail($sectionId);
        $this->authorize('create', Page::class);

        $this->sectionId = $seccion->id;
        $this->nombreSeccion = $seccion->name;
        $this->reset(['proyectoOrigen', 'buscar', 'elegidas']);
        $this->abierto = true;
    }

    public function traer(Duplicador $duplicador): void
    {
        $this->authorize('create', Page::class);

        if (! $this->elegidas) {
            $this->notification()->error('Nada que traer', 'Elige al menos una página.');

            return;
        }

        $destino = Section::where('project_id', $this->project->id)->findOrFail($this->sectionId);

        $paginas = Page::with('section')
            ->whereIn('id', $this->elegidas)
            ->where('section_id', '!=', $destino->id)
            ->get()
            ->all();

        $copias = $duplicador->paginasA($paginas, $destino, auth()->id());

        $this->abierto = false;
        $this->dispatch('contenido-actualizado');

        $this->notification()->success(
            count($copias) === 1 ? 'Página traída' : count($copias).' páginas traídas',
            'Quedaron al final de «'.$destino->name.'», sin categoría y tal como estaban.'
        );
    }

    public function render()
    {
        // Solo los proyectos que esta persona puede ver, y nunca el actual.
        $usuario = auth()->user();

        $proyectos = Project::with('client')
            ->where('id', '!=', $this->project->id)
            ->when(
                $usuario && ! $usuario->veTodoElContenido(),
                fn ($q) => $q->whereIn('id', $usuario->projects()->select('projects.id'))
            )
            ->orderBy('name')
            ->get();

        $paginas = collect();

        if ($this->proyectoOrigen) {
            $paginas = Page::with('section')
                ->whereHas('section', fn ($q) => $q->where('project_id', $this->proyectoOrigen))
                ->when($this->buscar !== '', fn ($q) => $q->where(function ($q) {
                    $q->where('title', 'like', '%'.$this->buscar.'%')
                        ->orWhere('summary', 'like', '%'.$this->buscar.'%');
                }))
                ->orderBy('title')
                ->limit(200)
                ->get();
        }

        return view('livewire.content.traer-paginas', [
            'proyectos' => $proyectos,
            'paginas' => $paginas,
        ]);
    }
}

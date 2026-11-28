<?php

namespace App\Livewire\Content;

use App\Models\Page;
use App\Models\PageVersion;
use App\Services\Historial\Diferencias;
use App\Services\Historial\HistorialDePaginas;
use Livewire\Attributes\On;
use Livewire\Component;
use WireUi\Traits\WireUiActions;

/**
 * Qué cambió en una página y cómo volver atrás.
 *
 * Se compara siempre contra lo que hay ahora, que es la pregunta real de
 * quien revisa: «¿qué se modificó desde entonces?».
 */
class HistorialPagina extends Component
{
    use WireUiActions;

    public Page $page;

    public bool $abierto = false;

    public ?int $versionId = null;

    public function mount(Page $page): void
    {
        $this->page = $page;
    }

    #[On('historial-abrir')]
    public function abrir(): void
    {
        $this->authorize('view', $this->page);

        $this->versionId = $this->versiones()->first()?->id;
        $this->abierto = true;
    }

    public function ver(int $id): void
    {
        $this->versionId = $id;
    }

    public function restaurar(HistorialDePaginas $historial): void
    {
        $this->authorize('update', $this->page);

        $version = PageVersion::where('page_id', $this->page->id)->findOrFail($this->versionId);

        $historial->restaurar($this->page, $version, auth()->id());

        $this->abierto = false;
        $this->dispatch('pagina-restaurada');

        $this->notification()->success(
            'Página restaurada',
            'Se volvió a la versión del '.$version->created_at->format('d/m/Y H:i').
            '. Lo que había quedó guardado en el historial.'
        );
    }

    /** @return \Illuminate\Support\Collection<int, PageVersion> */
    private function versiones()
    {
        return PageVersion::with('user')
            ->where('page_id', $this->page->id)
            ->orderByDesc('id')
            ->get();
    }

    public function render(Diferencias $diferencias)
    {
        $versiones = $this->versiones();
        $elegida = $versiones->firstWhere('id', $this->versionId);

        return view('livewire.content.historial-pagina', [
            'versiones' => $versiones,
            'elegida' => $elegida,
            'lineas' => $elegida
                ? $diferencias->resumidas($elegida->body_md, $this->page->body_md)
                : [],
            'resumen' => $elegida
                ? $diferencias->resumen($elegida->body_md, $this->page->body_md)
                : ['agregadas' => 0, 'quitadas' => 0],
        ]);
    }
}

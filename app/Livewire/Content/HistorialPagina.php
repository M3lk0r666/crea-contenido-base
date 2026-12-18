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

    /**
     * Pregunta antes de restaurar (T-37, fase 6.6.7).
     *
     * El editor vive en otro componente: quien pulsa el botón le pasa aquí si
     * tiene cambios sin guardar. Esos cambios no están en la base de datos ni
     * en el historial, así que se pierden al restaurar; lo guardado sí queda
     * archivado como una versión más (lo hace HistorialDePaginas::restaurar).
     * Cancelar no toca nada: ni el editor ni la versión elegida.
     */
    public function confirmarRestaurar(bool $sinGuardar = false): void
    {
        $this->authorize('update', $this->page);

        $version = PageVersion::where('page_id', $this->page->id)->findOrFail($this->versionId);
        $fecha = $version->created_at->format('d/m/Y H:i:s');

        $descripcion = 'El contenido actual de la página se reemplazará por el de la versión del '.$fecha.'. '
            .'Lo que está guardado ahora se conservará en el historial como una versión más'
            .' (si ya hay '.HistorialDePaginas::MAXIMO.' versiones, se descarta la más antigua).';

        if ($sinGuardar) {
            $descripcion .= ' Atención: el editor tiene cambios sin guardar. Esos cambios no están en el historial y se perderán.';
        }

        $this->dialog()->confirm([
            'title' => $sinGuardar ? '¿Restaurar y descartar los cambios sin guardar?' : '¿Restaurar esta versión?',
            'description' => $descripcion,
            'icon' => $sinGuardar ? 'error' : 'warning',
            // Con cambios sin guardar se pierde trabajo: botón destructivo en rojo (R-39).
            'accept' => $sinGuardar
                ? ['label' => 'Descartar cambios y restaurar', 'color' => 'negative', 'method' => 'restaurar']
                : ['label' => 'Sí, restaurar', 'method' => 'restaurar'],
            'reject' => ['label' => 'Cancelar'],
        ]);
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
            'Se volvió a la versión del '.$version->created_at->format('d/m/Y H:i:s').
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

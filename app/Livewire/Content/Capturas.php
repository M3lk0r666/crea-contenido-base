<?php

namespace App\Livewire\Content;

use App\Models\Media;
use App\Models\Page;
use App\Services\Media\BibliotecaDeMedios;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Livewire\Attributes\On;
use Livewire\Component;
use App\Rules\ContenidoReal;
use Livewire\WithFileUploads;
use WireUi\Traits\WireUiActions;

/**
 * Las capturas del proyecto, en un cajón que se abre al lado del editor.
 *
 * Antes vivían debajo del editor y con muchas capturas había que bajar la
 * página para buscarlas, perdiendo de vista lo que se escribía. Aquí se
 * abren, se elige una y se cierra, sin mover el texto de su sitio.
 *
 * Es un componente aparte del editor a propósito: subir un archivo no tiene
 * por qué volver a dibujar la vista previa de la página entera.
 */
class Capturas extends Component
{
    use WireUiActions;
    use WithFileUploads;

    public Page $page;

    public bool $abierto = false;

    public string $buscar = '';

    /** @var array<int, \Livewire\Features\SupportFileUploads\TemporaryUploadedFile> */
    public array $archivos = [];

    #[On('capturas-abrir')]
    public function abrir(): void
    {
        $this->abierto = true;
    }

    public function cerrar(): void
    {
        $this->abierto = false;
        $this->reset('buscar');
    }

    /** Sube una o varias capturas y las deja listas para insertar. */
    public function updatedArchivos(): void
    {
        $this->authorize('update', $this->page);

        $validador = Validator::make(
            ['archivos' => $this->archivos],
            ['archivos.*' => ['file', 'max:10240', 'mimes:png,jpg,jpeg,gif,webp,pdf', new ContenidoReal(['imagen', 'pdf'])]],
            [],
            ['archivos.*' => 'archivo']
        );

        if ($validador->fails()) {
            $this->notification()->error(
                'No se pudo subir',
                'Solo imágenes o PDF de hasta 10 MB.'
            );
            $this->reset('archivos');

            return;
        }

        $biblioteca = app(BibliotecaDeMedios::class);
        $carpeta = $this->page->section->slug;
        $subidos = 0;

        foreach ($this->archivos as $archivo) {
            $biblioteca->guardar($this->page->section->project, $archivo, $carpeta, auth()->id());
            $subidos++;
        }

        $this->reset('archivos', 'buscar');
        $this->notification()->success(
            $subidos === 1 ? 'Captura agregada' : "{$subidos} capturas agregadas",
            'Da clic en una para insertarla donde está el cursor.'
        );
    }

    /**
     * Livewire rechazó el archivo antes de llegar aquí (extensión o tamaño;
     * 6.6.6.1): el mismo aviso que cuando lo rechaza updatedArchivos().
     */
    public function subidaRechazada(): void
    {
        $this->resetErrorBag();
        $this->reset('archivos');
        $this->notification()->error('No se pudo subir', 'Solo imágenes o PDF de hasta 10 MB.');
    }

    /** Manda al editor el texto de la captura para insertarlo en el cursor. */
    public function insertar(int $mediaId): void
    {
        $medio = $this->delProyecto($mediaId);

        $this->dispatch('insertar-en-editor', texto: "\n".$medio->sintaxisMarkdown()."\n");
    }

    public function confirmarEliminarMedio(int $mediaId): void
    {
        $this->authorize('update', $this->page);

        $medio = $this->delProyecto($mediaId);

        $this->dialog()->confirm([
            'title' => '¿Eliminar esta captura?',
            'description' => "Las páginas que usen «{$medio->path}» quedarán con el hueco marcado.",
            'icon' => 'error', // destructivo en rojo (R-39)
            'accept' => ['label' => 'Sí, eliminar', 'color' => 'negative', 'method' => 'eliminarMedio', 'params' => $mediaId],
            'reject' => ['label' => 'Cancelar'],
        ]);
    }

    public function eliminarMedio(int $mediaId): void
    {
        $this->authorize('update', $this->page);

        app(BibliotecaDeMedios::class)->eliminar($this->delProyecto($mediaId));

        $this->notification()->success('Captura eliminada');
    }

    /** Ninguna captura de otro proyecto se toca desde aquí. */
    private function delProyecto(int $mediaId): Media
    {
        return Media::where('project_id', $this->page->section->project_id)->findOrFail($mediaId);
    }

    /** @return Collection<int, Media> */
    private function medios(): Collection
    {
        // Cerrado no se consulta nada: el editor se abre más seguido de lo
        // que se buscan capturas.
        if (! $this->abierto) {
            return collect();
        }

        return Media::where('project_id', $this->page->section->project_id)
            ->when($this->buscar !== '', fn ($q) => $q->where('path', 'like', '%'.$this->buscar.'%'))
            ->orderByDesc('id')
            ->limit(120)
            ->get();
    }

    public function render()
    {
        return view('livewire.content.capturas', [
            'medios' => $this->medios(),
            'cuantas' => Media::where('project_id', $this->page->section->project_id)->count(),
        ]);
    }
}

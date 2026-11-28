<?php

namespace App\Livewire\Content;

use App\Models\Project;
use App\Services\Etiquetas\EtiquetasDelProyecto;
use Livewire\Attributes\On;
use Livewire\Component;
use WireUi\Traits\WireUiActions;

/**
 * Las etiquetas del documento, todas juntas.
 *
 * Sirven para que el buscador del entregable encuentre una página con las
 * palabras que usaría quien busca. Verlas juntas es lo que permite detectar
 * las que quedaron escritas de tres maneras distintas.
 */
class Etiquetas extends Component
{
    use WireUiActions;

    public Project $project;

    public bool $abierto = false;

    public string $editando = '';

    public string $nuevoNombre = '';

    public function mount(Project $project): void
    {
        $this->project = $project;
    }

    #[On('etiquetas-abrir')]
    public function abrir(): void
    {
        $this->authorize('editContent', $this->project);
        $this->reset(['editando', 'nuevoNombre']);
        $this->abierto = true;
    }

    public function editar(string $etiqueta): void
    {
        $this->editando = $etiqueta;
        $this->nuevoNombre = $etiqueta;
    }

    public function cancelar(): void
    {
        $this->reset(['editando', 'nuevoNombre']);
    }

    public function renombrar(EtiquetasDelProyecto $servicio): void
    {
        $this->authorize('editContent', $this->project);

        $this->validate(
            ['nuevoNombre' => ['required', 'string', 'max:60']],
            [],
            ['nuevoNombre' => 'etiqueta']
        );

        $cambiadas = $servicio->renombrar($this->project, $this->editando, $this->nuevoNombre);

        $this->reset(['editando', 'nuevoNombre']);
        $this->dispatch('contenido-actualizado');

        $this->notification()->success(
            'Etiqueta actualizada',
            $cambiadas === 1 ? 'Cambió en 1 página.' : "Cambió en {$cambiadas} páginas."
        );
    }

    public function quitar(string $etiqueta, EtiquetasDelProyecto $servicio): void
    {
        $this->authorize('editContent', $this->project);

        $cambiadas = $servicio->renombrar($this->project, $etiqueta, '');

        $this->dispatch('contenido-actualizado');

        $this->notification()->success(
            'Etiqueta quitada',
            $cambiadas === 1 ? 'Se quitó de 1 página.' : "Se quitó de {$cambiadas} páginas."
        );
    }

    public function render(EtiquetasDelProyecto $servicio)
    {
        return view('livewire.content.etiquetas', [
            'etiquetas' => $servicio->resumen($this->project),
        ]);
    }
}

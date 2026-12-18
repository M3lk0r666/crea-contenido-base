<?php

namespace App\Livewire\Content;

use App\Models\Page;
use App\Models\PageComment;
use Livewire\Attributes\On;
use Livewire\Component;
use WireUi\Traits\WireUiActions;

/**
 * Notas entre quien escribe y quien revisa.
 *
 * No son parte del documento: nunca llegan al cliente. Sirven para dejar
 * dicho «falta la captura del paso 3» sin tener que escribirlo en el texto y
 * acordarse de borrarlo después.
 */
class ComentariosPagina extends Component
{
    use WireUiActions;

    public Page $page;

    public bool $abierto = false;

    public string $nuevo = '';

    public bool $verResueltos = false;

    public function mount(Page $page): void
    {
        $this->page = $page;
    }

    #[On('comentarios-abrir')]
    public function abrir(): void
    {
        $this->authorize('view', $this->page);
        $this->abierto = true;
    }

    public function comentar(): void
    {
        $this->authorize('view', $this->page);

        $this->validate(
            ['nuevo' => ['required', 'string', 'max:2000']],
            ['nuevo.required' => 'Escribe la nota antes de agregarla.'],
            ['nuevo' => 'nota']
        );

        $comentario = PageComment::create([
            'page_id' => $this->page->id,
            'user_id' => auth()->id(),
            'body' => trim($this->nuevo),
        ]);

        app(\App\Services\Avisos\Avisador::class)->comentario($comentario, auth()->user());

        $this->nuevo = '';
        $this->dispatch('comentarios-cambiaron');
    }

    public function resolver(int $id): void
    {
        $comentario = PageComment::where('page_id', $this->page->id)->findOrFail($id);
        $this->authorize('update', $this->page);

        $comentario->update(['resolved_at' => now(), 'resolved_by' => auth()->id()]);

        $this->dispatch('comentarios-cambiaron');
    }

    public function reabrir(int $id): void
    {
        $comentario = PageComment::where('page_id', $this->page->id)->findOrFail($id);
        $this->authorize('update', $this->page);

        $comentario->update(['resolved_at' => null, 'resolved_by' => null]);

        $this->dispatch('comentarios-cambiaron');
    }

    /**
     * Antes de borrar se pregunta (6.6.6, autorizado por Alberto). La
     * confirmación llama a eliminar(), que vuelve a comprobar el permiso.
     */
    public function confirmarEliminar(int $id): void
    {
        $comentario = PageComment::where('page_id', $this->page->id)->findOrFail($id);

        abort_unless(
            $comentario->user_id === auth()->id() || auth()->user()?->hasRole('admin'),
            403
        );

        $this->dialog()->confirm([
            'title' => '¿Eliminar esta nota?',
            'description' => 'La nota de revisión se borra para todos y no se puede recuperar. El texto de la página no cambia.',
            'icon' => 'error', // destructivo en rojo (R-39)
            'accept' => ['label' => 'Sí, eliminar', 'color' => 'negative', 'method' => 'eliminar', 'params' => $id],
            'reject' => ['label' => 'Cancelar'],
        ]);
    }

    public function eliminar(int $id): void
    {
        $comentario = PageComment::where('page_id', $this->page->id)->findOrFail($id);

        // Cada quien borra lo suyo; el admin puede borrar cualquiera.
        abort_unless(
            $comentario->user_id === auth()->id() || auth()->user()?->hasRole('admin'),
            403
        );

        $comentario->delete();

        $this->dispatch('comentarios-cambiaron');
    }

    public function render()
    {
        $comentarios = PageComment::with(['user', 'resolvedBy'])
            ->where('page_id', $this->page->id)
            ->when(! $this->verResueltos, fn ($q) => $q->whereNull('resolved_at'))
            ->orderBy('resolved_at')
            ->orderByDesc('id')
            ->get();

        return view('livewire.content.comentarios-pagina', [
            'comentarios' => $comentarios,
            'pendientes' => PageComment::where('page_id', $this->page->id)->whereNull('resolved_at')->count(),
        ]);
    }
}

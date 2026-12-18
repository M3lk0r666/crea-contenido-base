<?php

namespace App\Livewire\Content;

use App\Models\Page;
use App\Models\PageComment;
use App\Models\PageTemplate;
use App\Services\Historial\HistorialDePaginas;
use App\Services\Markdown\MarkdownRenderer;
use App\Services\Markdown\TiposDeNota;
use App\Services\Media\BibliotecaDeMedios;
use App\Services\Variables\VariablesDelProyecto;
use Livewire\Attributes\On;
use Livewire\Component;
use WireUi\Traits\WireUiActions;

/**
 * Escribe el contenido de una página y lo muestra al lado tal como se verá.
 * La vista previa sale del mismo motor que el archivo entregado.
 */
class PageEditor extends Component
{
    use WireUiActions;

    public Page $page;

    public string $body_md = '';

    /** Texto guardado, para saber si hay cambios pendientes. */
    public string $guardado = '';

    public function mount(Page $page): void
    {
        $this->authorize('update', $page);

        $this->page = $page->load('section.project');
        $this->body_md = (string) $page->body_md;
        $this->guardado = $this->body_md;
    }

    public function hayCambios(): bool
    {
        return $this->body_md !== $this->guardado;
    }

    public function guardar(HistorialDePaginas $historial): void
    {
        $this->authorize('update', $this->page);

        $resultado = $this->motor()->render($this->body_md);

        // Se archiva lo que había antes de pisarlo, para poder volver atrás.
        $historial->registrar($this->page, ['body_md' => $this->body_md], auth()->id());

        $this->page->update([
            'body_md' => $this->body_md,
            'body_html' => $resultado->html,
            'updated_by' => auth()->id(),
        ]);

        $this->guardado = $this->body_md;

        $this->notification()->success(
            'Página guardada',
            $resultado->tieneAvisos() ? 'Revisa los avisos de abajo.' : $this->page->title
        );
    }

    #[On('contenido-actualizado')]
    public function refrescarDatos(): void
    {
        $this->page->refresh();
    }

    private function motor(): MarkdownRenderer
    {
        return app(MarkdownRenderer::class)->conImagenes(
            app(BibliotecaDeMedios::class)->resolvedorDeUrls($this->page->section->project)
        );
    }

    /** Arrancar con una plantilla cuando la página todavía está vacía. */
    public function usarPlantilla(int $id): void
    {
        $this->authorize('update', $this->page);

        if (trim($this->body_md) !== '') {
            return;
        }

        $this->body_md = (string) PageTemplate::find($id)?->body_md;

        $this->notification()->info(
            'Plantilla puesta',
            'Reemplaza los textos de ejemplo y guarda.'
        );
    }

    #[On('comentarios-cambiaron')]
    public function contarNotas(): void
    {
        // El render recalcula el contador; basta con volver a dibujar.
    }

    #[On('pagina-restaurada')]
    public function recargar(): void
    {
        $this->page->refresh();
        $this->body_md = (string) $this->page->body_md;
        $this->guardado = $this->body_md;
    }

    /**
     * Las variables del estilo con el que se entrega este documento.
     *
     * @return array<string, string>
     */
    private function coloresDelEstilo(): array
    {
        $proyecto = $this->page->section->project;

        return app(\App\Services\Estilo\VariablesDelEstilo::class)->variables(
            app(\App\Services\Estilo\CatalogoDeEstilos::class)->resolver($proyecto->estiloEfectivo()),
            $proyecto->tipografiaEfectiva(),
        );
    }

    public function render()
    {
        // La vista previa muestra el valor de las variables, no «{{sede}}»:
        // así se revisa lo que leerá el cliente. En la base se guarda el
        // Markdown tal como se escribió.
        $variables = app(VariablesDelProyecto::class);
        $valores = $variables->de($this->page->section->project);

        $resultado = $this->motor()->render($variables->aplicar($this->body_md, $valores));

        // Enlaces internos que apuntan a páginas que no existen.
        $rotos = [];

        foreach ($resultado->enlaces as $referencia) {
            [$seccion, $pagina] = array_pad(explode('/', $referencia, 2), 2, null);

            $existe = Page::whereHas('section', fn ($q) => $q
                ->where('project_id', $this->page->section->project_id)
                ->where('slug', $seccion)
            )->where('slug', $pagina)->exists();

            if (! $existe) {
                $rotos[] = $referencia;
            }
        }

        // Índice del documento para el panel de la izquierda: solo lo necesario.
        $columnas = ['id', 'section_id', 'category_id', 'title', 'status', 'position'];
        $arbol = $this->page->section->project->sections()
            ->with([
                'categories.pages' => fn ($q) => $q->select($columnas)->orderBy('position')->orderBy('id'),
                'pages' => fn ($q) => $q->select($columnas)->whereNull('category_id')->orderBy('position')->orderBy('id'),
            ])
            ->withCount('pages')
            ->get();

        return view('livewire.content.page-editor', [
            'arbol' => $arbol,
            'tiposDeNota' => TiposDeNota::paraElEditor(),
            'vistaPrevia' => $resultado->html,
            'avisos' => $resultado->avisos,
            'enlacesRotos' => $rotos,
            'variables' => $valores,
            // Los colores del estilo con el que se va a entregar: la vista
            // previa se pinta igual que el documento que recibe el cliente.
            'coloresDelTema' => collect($this->coloresDelEstilo())
                ->except('--tipografia')
                ->map(fn ($valor, $nombre) => $nombre.': '.$valor)
                ->implode('; '),
            // Nombre legible del estilo del proyecto (o del predeterminado),
            // solo para informar en la barra de la vista previa (6.6.6).
            'nombreDelEstilo' => app(\App\Services\Estilo\CatalogoDeEstilos::class)
                ->resolver($this->page->section->project->estiloEfectivo())->nombre,
            'variablesSinValor' => $variables->faltantes($this->body_md, $valores),
            'notasPendientes' => PageComment::where('page_id', $this->page->id)->whereNull('resolved_at')->count(),
            // Solo hacen falta con la página en blanco.
            'plantillas' => trim($this->body_md) === ''
                ? PageTemplate::paraTipo($this->page->section->project->type)->enOrden()->get()
                : collect(),
        ]);
    }
}

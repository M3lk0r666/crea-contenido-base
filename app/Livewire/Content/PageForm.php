<?php

namespace App\Livewire\Content;

use App\Enums\PageStatus;
use App\Models\Category;
use App\Models\Page;
use App\Models\PageTemplate;
use App\Models\Section;
use App\Services\Etiquetas\EtiquetasDelProyecto;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use Livewire\Attributes\On;
use Livewire\Component;
use WireUi\Traits\WireUiActions;

/**
 * Datos de la página. El cuerpo en Markdown se edita en su propia pantalla.
 */
class PageForm extends Component
{
    use WireUiActions;

    public bool $abierto = false;

    public ?int $pageId = null;

    public ?int $section_id = null;

    public ?int $category_id = null;

    public string $title = '';

    public string $slug = '';

    public string $summary = '';

    public string $portal_path = '';

    public string $tags = '';

    public string $status = 'borrador';

    /** Solo al crear: con qué esqueleto arranca el contenido. */
    public ?int $template_id = null;

    protected function rules(): array
    {
        return [
            'section_id' => ['required', 'exists:sections,id'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'title' => ['required', 'string', 'max:255'],
            'slug' => [
                'nullable', 'string', 'max:255', 'alpha_dash',
                Rule::unique('pages', 'slug')
                    ->where(fn ($q) => $q->where('section_id', $this->section_id))
                    ->ignore($this->pageId),
            ],
            'summary' => ['nullable', 'string', 'max:255'],
            'portal_path' => ['nullable', 'string', 'max:255'],
            'tags' => ['nullable', 'string', 'max:500'],
            'status' => ['required', new Enum(PageStatus::class)],
            'template_id' => ['nullable', 'exists:page_templates,id'],
        ];
    }

    protected function validationAttributes(): array
    {
        return [
            'title' => 'título',
            'slug' => 'identificador',
            'summary' => 'resumen',
            'portal_path' => 'ruta en el portal',
            'tags' => 'etiquetas',
            'status' => 'estado',
            'category_id' => 'categoría',
            'template_id' => 'plantilla',
        ];
    }

    #[On('pagina-crear')]
    public function crear(int $sectionId, ?int $categoryId = null): void
    {
        $seccion = Section::with('project')->findOrFail($sectionId);
        $this->authorize('update', $seccion);

        $this->limpiar();
        $this->section_id = $sectionId;
        $this->category_id = $categoryId;
        $this->template_id = $this->plantillas()->firstWhere('is_default', true)?->id
            ?? $this->plantillas()->first()?->id;
        $this->abierto = true;
    }

    #[On('pagina-editar')]
    public function editar(int $id): void
    {
        $pagina = Page::findOrFail($id);
        $this->authorize('update', $pagina);

        $this->limpiar();
        $this->pageId = $pagina->id;
        $this->section_id = $pagina->section_id;
        $this->category_id = $pagina->category_id;
        $this->title = $pagina->title;
        $this->slug = $pagina->slug;
        $this->summary = (string) $pagina->summary;
        $this->portal_path = (string) $pagina->portal_path;
        $this->tags = (string) $pagina->tags;
        $this->status = $pagina->status->value;
        $this->template_id = null;
        $this->abierto = true;
    }

    public function guardar(): void
    {
        $pagina = $this->pageId ? Page::findOrFail($this->pageId) : null;

        if ($pagina) {
            $this->authorize('update', $pagina);
        } else {
            $this->authorize('update', Section::findOrFail($this->section_id));
        }

        $datos = $this->validate();
        $plantillaId = $datos['template_id'] ?? null;
        unset($datos['template_id']);

        if (blank($datos['slug'])) {
            $datos['slug'] = Page::slugUnico($datos['title'], (int) $datos['section_id'], $this->pageId);
        }

        $datos['updated_by'] = auth()->id();

        // La plantilla solo se aplica al crear: al editar pisaría lo escrito.
        if (! $this->pageId && $plantillaId) {
            $datos['body_md'] = (string) PageTemplate::find($plantillaId)?->body_md;
        }

        $pagina = Page::updateOrCreate(['id' => $this->pageId], $datos);

        $this->abierto = false;
        $this->dispatch('contenido-actualizado');
        $this->notification()->success($this->pageId ? 'Página actualizada' : 'Página creada', $pagina->title);
        $this->limpiar();
    }

    public function limpiar(): void
    {
        $this->reset(['pageId', 'category_id', 'title', 'slug', 'summary', 'portal_path', 'tags', 'template_id']);
        $this->status = PageStatus::Borrador->value;
        $this->resetValidation();
    }

    /** Agrega una etiqueta que ya se usa en el documento, sin repetirla. */
    public function agregarEtiqueta(string $etiqueta): void
    {
        $servicio = app(EtiquetasDelProyecto::class);

        $actuales = collect(explode(',', $this->tags))
            ->map(fn ($e) => trim($e))
            ->filter();

        $yaEsta = $actuales->contains(
            fn ($e) => $servicio->normalizar($e) === $servicio->normalizar($etiqueta)
        );

        if (! $yaEsta) {
            $this->tags = $actuales->push($etiqueta)->implode(', ');
        }
    }

    /** @return \Illuminate\Support\Collection<int, PageTemplate> */
    public function plantillas()
    {
        $tipo = $this->section_id
            ? Section::with('project')->find($this->section_id)?->project?->type
            : null;

        return PageTemplate::paraTipo($tipo)->enOrden()->get();
    }

    /** @return array<int, string> */
    private function etiquetasUsadas(): array
    {
        $proyecto = $this->section_id
            ? Section::with('project')->find($this->section_id)?->project
            : null;

        return $proyecto
            ? array_slice(array_column(app(EtiquetasDelProyecto::class)->resumen($proyecto), 'etiqueta'), 0, 12)
            : [];
    }

    public function render()
    {
        return view('livewire.content.page-form', [
            'plantillas' => $this->pageId ? collect() : $this->plantillas(),
            'etiquetasUsadas' => $this->etiquetasUsadas(),
            'categorias' => $this->section_id
                ? Category::where('section_id', $this->section_id)
                    ->orderBy('position')->get()
                    ->map(fn (Category $c) => ['id' => $c->id, 'name' => $c->name])->all()
                : [],
            'estados' => PageStatus::options(),
        ]);
    }
}

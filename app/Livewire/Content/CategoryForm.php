<?php

namespace App\Livewire\Content;

use App\Models\Category;
use App\Models\Section;
use Illuminate\Validation\Rule;
use Livewire\Attributes\On;
use Livewire\Component;
use WireUi\Traits\WireUiActions;

class CategoryForm extends Component
{
    use WireUiActions;

    public bool $abierto = false;

    public ?int $categoryId = null;

    public ?int $section_id = null;

    public string $name = '';

    public string $slug = '';

    protected function rules(): array
    {
        return [
            'section_id' => ['required', 'exists:sections,id'],
            'name' => ['required', 'string', 'max:255'],
            'slug' => [
                'nullable', 'string', 'max:255', 'alpha_dash',
                Rule::unique('categories', 'slug')
                    ->where(fn ($q) => $q->where('section_id', $this->section_id))
                    ->ignore($this->categoryId),
            ],
        ];
    }

    protected function validationAttributes(): array
    {
        return ['name' => 'nombre', 'slug' => 'identificador'];
    }

    #[On('categoria-crear')]
    public function crear(int $sectionId): void
    {
        $this->authorize('update', Section::findOrFail($sectionId));
        $this->limpiar();
        $this->section_id = $sectionId;
        $this->abierto = true;
    }

    #[On('categoria-editar')]
    public function editar(int $id): void
    {
        $categoria = Category::findOrFail($id);
        $this->authorize('update', $categoria);

        $this->limpiar();
        $this->categoryId = $categoria->id;
        $this->section_id = $categoria->section_id;
        $this->name = $categoria->name;
        $this->slug = $categoria->slug;
        $this->abierto = true;
    }

    public function guardar(): void
    {
        $categoria = $this->categoryId ? Category::findOrFail($this->categoryId) : null;

        if ($categoria) {
            $this->authorize('update', $categoria);
        } else {
            $this->authorize('update', Section::findOrFail($this->section_id));
        }

        $datos = $this->validate();

        if (blank($datos['slug'])) {
            $datos['slug'] = Category::slugUnico($datos['name'], (int) $datos['section_id'], $this->categoryId);
        }

        $categoria = Category::updateOrCreate(['id' => $this->categoryId], $datos);

        $this->abierto = false;
        $this->dispatch('contenido-actualizado');
        $this->notification()->success($this->categoryId ? 'Categoría actualizada' : 'Categoría creada', $categoria->name);
        $this->limpiar();
    }

    public function limpiar(): void
    {
        $this->reset(['categoryId', 'name', 'slug']);
        $this->resetValidation();
    }

    public function render()
    {
        return view('livewire.content.category-form');
    }
}

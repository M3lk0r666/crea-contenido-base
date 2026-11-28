<?php

namespace App\Livewire\Content;

use App\Enums\SectionStatus;
use App\Models\Project;
use App\Models\Section;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use Livewire\Attributes\On;
use Livewire\Component;
use WireUi\Traits\WireUiActions;

class SectionForm extends Component
{
    use WireUiActions;

    public bool $abierto = false;

    public ?int $sectionId = null;

    public ?int $project_id = null;

    public string $name = '';

    public string $slug = '';

    public string $description = '';

    public string $search_placeholder = '';

    public string $status = 'activa';

    protected function rules(): array
    {
        return [
            'project_id' => ['required', 'exists:projects,id'],
            'name' => ['required', 'string', 'max:255'],
            'slug' => [
                'nullable', 'string', 'max:255', 'alpha_dash',
                Rule::unique('sections', 'slug')
                    ->where(fn ($q) => $q->where('project_id', $this->project_id))
                    ->ignore($this->sectionId),
            ],
            'description' => ['nullable', 'string', 'max:255'],
            'search_placeholder' => ['nullable', 'string', 'max:255'],
            'status' => ['required', new Enum(SectionStatus::class)],
        ];
    }

    protected function validationAttributes(): array
    {
        return [
            'name' => 'nombre',
            'slug' => 'identificador',
            'description' => 'descripción',
            'search_placeholder' => 'texto del buscador',
            'status' => 'estado',
        ];
    }

    #[On('seccion-crear')]
    public function crear(int $projectId): void
    {
        $this->authorize('create', Section::class);
        $this->limpiar();
        $this->project_id = $projectId;
        $this->abierto = true;
    }

    #[On('seccion-editar')]
    public function editar(int $id): void
    {
        $seccion = Section::findOrFail($id);
        $this->authorize('update', $seccion);

        $this->limpiar();
        $this->sectionId = $seccion->id;
        $this->project_id = $seccion->project_id;
        $this->name = $seccion->name;
        $this->slug = $seccion->slug;
        $this->description = (string) $seccion->description;
        $this->search_placeholder = (string) $seccion->search_placeholder;
        $this->status = $seccion->status->value;
        $this->abierto = true;
    }

    public function guardar(): void
    {
        $seccion = $this->sectionId ? Section::findOrFail($this->sectionId) : null;

        if ($seccion) {
            $this->authorize('update', $seccion);
        } else {
            $this->authorize('editContent', Project::findOrFail($this->project_id));
        }

        $datos = $this->validate();

        if (blank($datos['slug'])) {
            $datos['slug'] = Section::slugUnico($datos['name'], (int) $datos['project_id'], $this->sectionId);
        }

        $seccion = Section::updateOrCreate(['id' => $this->sectionId], $datos);

        $this->abierto = false;
        $this->dispatch('contenido-actualizado');
        $this->notification()->success($this->sectionId ? 'Sección actualizada' : 'Sección creada', $seccion->name);
        $this->limpiar();
    }

    public function limpiar(): void
    {
        $this->reset(['sectionId', 'name', 'slug', 'description', 'search_placeholder']);
        $this->status = SectionStatus::Activa->value;
        $this->resetValidation();
    }

    public function render()
    {
        return view('livewire.content.section-form', [
            'estados' => SectionStatus::options(),
        ]);
    }
}

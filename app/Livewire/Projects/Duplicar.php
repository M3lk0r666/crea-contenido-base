<?php

namespace App\Livewire\Projects;

use App\Models\Client;
use App\Models\Project;
use App\Services\Duplicar\Duplicador;
use App\Services\Variables\VariablesDelProyecto;
use Livewire\Attributes\On;
use Livewire\Component;
use WireUi\Traits\WireUiActions;

/**
 * Copiar un documento para otra sede o cliente.
 *
 * Al duplicar se muestran las variables que el contenido usa, porque cambiar
 * sus valores es justo lo que se va a hacer enseguida: así se hace de una vez
 * y el documento nuevo queda correcto desde el primer momento.
 */
class Duplicar extends Component
{
    use WireUiActions;

    public bool $abierto = false;

    public ?int $projectId = null;

    public string $nombreOrigen = '';

    public string $name = '';

    public ?int $client_id = null;

    /** @var array<int, array{nombre: string, valor: string}> */
    public array $variables = [];

    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'client_id' => ['required', 'exists:clients,id'],
            'variables' => ['array', 'max:40'],
            'variables.*.nombre' => ['nullable', 'string', 'max:40'],
            'variables.*.valor' => ['nullable', 'string', 'max:255'],
        ];
    }

    protected function validationAttributes(): array
    {
        return ['name' => 'nombre', 'client_id' => 'cliente'];
    }

    #[On('proyecto-duplicar')]
    public function abrir(int $id, VariablesDelProyecto $servicio): void
    {
        $proyecto = Project::findOrFail($id);
        $this->authorize('create', Project::class);
        $this->authorize('view', $proyecto);

        $this->resetValidation();

        $this->projectId = $proyecto->id;
        $this->nombreOrigen = $proyecto->name;
        $this->name = $proyecto->name.' (copia)';
        $this->client_id = $proyecto->client_id;

        $this->variables = [];

        foreach ($servicio->usadasEn($proyecto) as $nombre => $valor) {
            $this->variables[] = ['nombre' => $nombre, 'valor' => $valor];
        }

        $this->abierto = true;
    }

    public function duplicar(Duplicador $duplicador): void
    {
        $origen = Project::with('creators')->findOrFail($this->projectId);

        $this->authorize('create', Project::class);
        $this->authorize('view', $origen);

        $datos = $this->validate();

        $valores = [];

        foreach ($datos['variables'] ?? [] as $fila) {
            $nombre = trim((string) ($fila['nombre'] ?? ''));

            if ($nombre !== '') {
                $valores[$nombre] = (string) ($fila['valor'] ?? '');
            }
        }

        $copia = $duplicador->proyecto($origen, [
            'name' => $datos['name'],
            'client_id' => (int) $datos['client_id'],
            'variables' => $valores,
        ], auth()->id());

        $this->abierto = false;
        $this->dispatch('refreshDatatable');
        $this->dispatch('proyectos-cambiaron');

        $this->notification()->success(
            'Documento duplicado',
            "«{$copia->name}» ya tiene su propia copia del contenido y las imágenes."
        );

        $this->redirectRoute('admin.projects.show', $copia->id, navigate: false);
    }

    public function render()
    {
        return view('livewire.projects.duplicar', [
            'clientes' => Client::orderBy('name')->get(['id', 'name']),
        ]);
    }
}

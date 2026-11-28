<?php

namespace App\Livewire\Projects;

use App\Enums\OutputMode;
use App\Enums\ProjectStatus;
use App\Enums\ProjectType;
use App\Models\Client;
use App\Models\Project;
use App\Models\User;
use App\Services\Estilo\CatalogoDeEstilos;
use App\Services\Estilo\VariablesDelEstilo;
use App\Services\Variables\VariablesDelProyecto;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\On;
use Livewire\Component;
use WireUi\Traits\WireUiActions;

class Form extends Component
{
    use WireUiActions;

    /**
     * El formulario pide bastante, así que se reparte en pestañas.
     *
     * Aquí se declara qué campo vive en cuál: sirve para marcar la pestaña
     * que tiene un error y para saltar a ella al guardar. Sin esto, un error
     * en una pestaña escondida dejaría al usuario mirando un botón que no
     * hace nada.
     */
    public const PESTANAS = [
        'documento' => [
            'client_id', 'name', 'subtitle', 'type', 'description',
            'version', 'status', 'creadores', 'creadores.*',
        ],
        'apariencia' => ['design', 'font_stack'],
        'variables' => ['variables', 'variables.*.nombre', 'variables.*.valor'],
        'entrega' => ['output_mode', 'output_filename', 'slug'],
    ];

    public bool $abierto = false;

    public ?int $projectId = null;

    /** Cliente fijo cuando el formulario se abre desde la ficha de un cliente. */
    public ?int $clienteFijo = null;

    public ?int $client_id = null;

    public string $name = '';

    public string $slug = '';

    public string $type = 'manual';

    public string $subtitle = '';

    public string $description = '';

    public string $version = '1.0';

    public string $output_filename = '';

    public string $output_mode = 'autocontenido';

    public string $status = 'en_edicion';

    /** Vacío = hereda el estilo del cliente. Es el id de una carpeta, no una llave. */
    public string $design = '';

    /** Vacío = la que traiga el estilo, o la del cliente si eligió una. */
    public string $font_stack = '';

    /**
     * Datos que cambian entre documentos y se escriben como {{sede}}.
     *
     * @var array<int, array{nombre: string, valor: string}>
     */
    public array $variables = [];

    /** @var array<int, int> */
    public array $creadores = [];

    protected function rules(): array
    {
        return [
            'client_id' => ['required', 'exists:clients,id'],
            'name' => ['required', 'string', 'max:255'],
            'slug' => [
                'nullable', 'string', 'max:255', 'alpha_dash',
                Rule::unique('projects', 'slug')
                    ->where(fn ($q) => $q->where('client_id', $this->client_id))
                    ->ignore($this->projectId),
            ],
            'type' => ['required', new Enum(ProjectType::class)],
            'subtitle' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'version' => ['required', 'string', 'max:20'],
            'output_filename' => ['nullable', 'string', 'max:255'],
            // Solo las dos formas habituales: el Markdown y el PDF se piden
            // al construir, no se guardan como la entrega de siempre.
            'output_mode' => ['required', Rule::in(array_column(OutputMode::options(OutputMode::habituales()), 'id'))],
            'status' => ['required', new Enum(ProjectStatus::class)],
            // Los estilos viven en disco, así que la regla pregunta al catálogo.
            'design' => ['nullable', 'string', Rule::in(
                app(CatalogoDeEstilos::class)->todos()->keys()->all()
            )],
            'font_stack' => ['nullable', 'string', Rule::in(
                array_keys(VariablesDelEstilo::TIPOGRAFIAS)
            )],
            'variables' => ['array', 'max:40'],
            'variables.*.nombre' => ['nullable', 'string', 'max:40', 'regex:/^[a-zA-Z0-9_.-]*$/'],
            'variables.*.valor' => ['nullable', 'string', 'max:255'],
            'creadores' => ['array'],
            'creadores.*' => ['exists:users,id'],
        ];
    }

    protected function validationAttributes(): array
    {
        return [
            'client_id' => 'cliente',
            'name' => 'nombre',
            'slug' => 'identificador',
            'type' => 'tipo',
            'subtitle' => 'subtítulo',
            'version' => 'versión',
            'output_filename' => 'nombre del archivo',
            'output_mode' => 'modo de entrega',
            'status' => 'estado',
            'design' => 'estilo',
            'font_stack' => 'tipografía',
            'variables.*.nombre' => 'nombre de la variable',
            'variables.*.valor' => 'valor de la variable',
            'creadores' => 'creadores',
        ];
    }

    #[On('proyecto-crear')]
    public function crear(?int $clientId = null): void
    {
        $this->authorize('create', Project::class);

        $this->limpiar();
        $this->client_id = $clientId ?? $this->clienteFijo;
        $this->abierto = true;
        $this->dispatch('ir-a-pestana', pestana: 'documento');
    }

    #[On('proyecto-editar')]
    public function editar(int $id): void
    {
        $proyecto = Project::with('creators')->findOrFail($id);
        $this->authorize('update', $proyecto);

        $this->limpiar();
        $this->projectId = $proyecto->id;
        $this->client_id = $proyecto->client_id;
        $this->name = $proyecto->name;
        $this->slug = $proyecto->slug;
        $this->type = $proyecto->type->value;
        $this->subtitle = (string) $proyecto->subtitle;
        $this->description = (string) $proyecto->description;
        $this->version = $proyecto->version;
        $this->output_filename = (string) $proyecto->output_filename;
        $this->output_mode = $proyecto->output_mode->value;
        $this->status = $proyecto->status->value;
        $this->design = (string) $proyecto->design;
        $this->font_stack = (string) $proyecto->font_stack;
        $this->variables = $this->comoLista(app(VariablesDelProyecto::class)->de($proyecto));
        $this->creadores = $proyecto->creators->pluck('id')->all();
        $this->abierto = true;
        $this->dispatch('ir-a-pestana', pestana: 'documento');
    }

    public function guardar(): void
    {
        $proyecto = $this->projectId ? Project::findOrFail($this->projectId) : null;
        $this->authorize($proyecto ? 'update' : 'create', $proyecto ?? Project::class);

        try {
            $datos = $this->validate();
        } catch (ValidationException $error) {
            $this->dispatch('ir-a-pestana', pestana: $this->pestanaDelPrimerError($error));

            throw $error;
        }

        $creadores = $datos['creadores'] ?? [];
        $variables = $datos['variables'] ?? [];
        unset($datos['creadores'], $datos['variables']);

        // Cadena vacía en un radio significa «heredar», y eso en la base es null.
        $datos['design'] = $datos['design'] ?: null;
        $datos['font_stack'] = $datos['font_stack'] ?: null;

        if (blank($datos['slug'])) {
            $datos['slug'] = Project::slugUnico($datos['name'], (int) $datos['client_id'], $this->projectId);
        }

        $proyecto = Project::updateOrCreate(['id' => $this->projectId], $datos);
        $cambios = $proyecto->creators()->sync($creadores);
        app(\App\Services\Avisos\Avisador::class)->asignados($proyecto, $cambios['attached'], auth()->user());

        $proyecto->settings = array_merge($proyecto->settings ?? [], [
            'variables' => $this->comoMapa($variables),
        ]);
        $proyecto->save();

        $this->abierto = false;
        $this->dispatch('refreshDatatable');
        $this->dispatch('proyectos-cambiaron');
        $this->notification()->success(
            $this->projectId ? 'Proyecto actualizado' : 'Proyecto creado',
            $proyecto->name
        );
        $this->limpiar();
    }

    public function limpiar(): void
    {
        $this->reset([
            'projectId', 'name', 'slug', 'subtitle', 'description',
            'output_filename', 'creadores', 'design', 'font_stack', 'variables',
        ]);
        $this->client_id = $this->clienteFijo;
        $this->type = ProjectType::Manual->value;
        $this->version = '1.0';
        $this->output_mode = OutputMode::SelfContained->value;
        $this->status = ProjectStatus::EnEdicion->value;
        $this->resetValidation();
    }

    public function agregarVariable(): void
    {
        $this->variables[] = ['nombre' => '', 'valor' => ''];
    }

    public function quitarVariable(int $posicion): void
    {
        unset($this->variables[$posicion]);
        $this->variables = array_values($this->variables);
    }

    /** Trae las variables que el contenido ya usa y todavía no están capturadas. */
    public function detectarVariables(VariablesDelProyecto $servicio): void
    {
        if (! $this->projectId) {
            return;
        }

        $usadas = $servicio->usadasEn(Project::findOrFail($this->projectId));
        $capturadas = array_column($this->variables, 'nombre');
        $nuevas = 0;

        foreach ($usadas as $nombre => $valor) {
            if (! in_array($nombre, $capturadas, true)) {
                $this->variables[] = ['nombre' => $nombre, 'valor' => $valor];
                $nuevas++;
            }
        }

        $this->notification()->info(
            $nuevas > 0 ? "Se agregaron {$nuevas} variable(s)" : 'Sin variables nuevas',
            $nuevas > 0 ? 'Escribe su valor y guarda.' : 'El contenido no usa ninguna variable sin capturar.'
        );
    }

    /**
     * Las pestañas tal como se dibujan, cada una con los campos que le tocan
     * para poder marcarla cuando algo falle.
     *
     * @return array<string, array{nombre: string, icono: string, campos: array<int, string>}>
     */
    private function pestanas(): array
    {
        $titulos = [
            'documento' => ['nombre' => 'Documento', 'icono' => 'ri-file-text-line'],
            'apariencia' => ['nombre' => 'Apariencia', 'icono' => 'ri-palette-line'],
            'variables' => ['nombre' => 'Variables', 'icono' => 'ri-braces-line'],
            'entrega' => ['nombre' => 'Entrega', 'icono' => 'ri-send-plane-line'],
        ];

        foreach ($titulos as $id => $datos) {
            $titulos[$id]['campos'] = self::PESTANAS[$id];
        }

        return $titulos;
    }

    /** La primera pestaña, en el orden en que se ven, que tenga algo mal. */
    private function pestanaDelPrimerError(ValidationException $error): string
    {
        $fallidos = array_keys($error->validator->errors()->messages());

        foreach (self::PESTANAS as $pestana => $campos) {
            foreach ($fallidos as $campo) {
                foreach ($campos as $patron) {
                    if (Str::is($patron, $campo)) {
                        return $pestana;
                    }
                }
            }
        }

        return 'documento';
    }

    /** @param array<string, string> $mapa @return array<int, array{nombre: string, valor: string}> */
    private function comoLista(array $mapa): array
    {
        $lista = [];

        foreach ($mapa as $nombre => $valor) {
            $lista[] = ['nombre' => (string) $nombre, 'valor' => (string) $valor];
        }

        return $lista;
    }

    /** @param array<int, array{nombre?: string, valor?: string}> $lista @return array<string, string> */
    private function comoMapa(array $lista): array
    {
        $servicio = app(VariablesDelProyecto::class);
        $mapa = [];

        foreach ($lista as $fila) {
            $nombre = $servicio->normalizar((string) ($fila['nombre'] ?? ''));

            // Una fila sin nombre es una que se empezó y no se terminó.
            if ($nombre !== '') {
                $mapa[$nombre] = (string) ($fila['valor'] ?? '');
            }
        }

        ksort($mapa);

        return $mapa;
    }

    /**
     * El estilo con el que se vería hoy este documento.
     *
     * Hace falta en el formulario para saber si tiene sentido ofrecer la
     * tipografía: los estilos que traen sus fuentes incrustadas la ignoran.
     */
    public function estiloElegido(): \App\Services\Estilo\Estilo
    {
        return app(CatalogoDeEstilos::class)->resolver($this->design ?: null);
    }

    public function render()
    {
        return view('livewire.projects.form', [
            'pestanas' => $this->pestanas(),
            'clientes' => Client::orderBy('name')->get(['id', 'name'])
                ->map(fn (Client $c) => ['id' => $c->id, 'name' => $c->name])->all(),
            'tipos' => ProjectType::options(),
            'modos' => OutputMode::options(OutputMode::habituales()),
            'estados' => ProjectStatus::options(),
            'estilos' => app(CatalogoDeEstilos::class)->todos(),
            // Con cuál se va a ver de verdad: decide si la tipografía se
            // ofrece o no, porque hay estilos que traen la suya incrustada.
            'estiloElegido' => $this->estiloElegido(),
            'tipografias' => VariablesDelEstilo::TIPOGRAFIAS,
            'vistaPrevia' => $this->projectId
                ? route('admin.projects.preview', $this->projectId)
                : null,
            'usuarios' => User::orderBy('name')->get(['id', 'name', 'email'])
                ->map(fn (User $u) => ['id' => $u->id, 'name' => $u->name, 'description' => $u->email])->all(),
        ]);
    }
}

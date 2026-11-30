<?php

namespace App\Livewire\Projects;

use App\Enums\ProjectStatus;
use App\Enums\ProjectType;
use App\Livewire\Concerns\EstiloDeTabla;
use App\Models\Client;
use App\Models\Project;
use Illuminate\Database\Eloquent\Builder;
use Rappasoft\LaravelLivewireTables\DataTableComponent;
use Rappasoft\LaravelLivewireTables\Views\Column;
use Rappasoft\LaravelLivewireTables\Views\Filters\SelectFilter;
use WireUi\Traits\WireUiActions;

class Table extends DataTableComponent
{
    use EstiloDeTabla;
    use WireUiActions;

    protected $model = Project::class;

    /** Si viene, la tabla solo muestra los proyectos de ese cliente. */
    public ?int $clientId = null;

    public function configure(): void
    {
        $this->setPrimaryKey('id')
            // El paquete limita el SELECT a las columnas declaradas: aquí se piden
            // la clave, la llave foránea que necesita with('client') y el subtítulo.
            ->setAdditionalSelects([
                'projects.id as id',
                'projects.client_id as client_id',
                'projects.subtitle as subtitle',
                'projects.version as version',
                // Sin esto, «autor» no encuentra a nadie y toda fila diría
                // «sin registrar». Es la misma trampa del user_id de builds.
                'projects.created_by as created_by',
            ])
            ->setDefaultSort('updated_at', 'desc')
            ->setSearchPlaceholder($this->clientId ? 'Filtrar proyectos de este cliente…' : 'Buscar por nombre o cliente…')
            ->setEmptyMessage('No hay proyectos que mostrar.')
            ->setPerPageAccepted([10, 25, 50])
            ->setColumnSelectDisabled()
            ->setFilterLayoutSlideDown()
            // El orden por omisión es la fecha de modificación, que no es una
            // columna: su etiqueta saldría vacía. Las flechas de cada columna
            // ya dicen cómo está ordenado.
            ->setSortingPillsDisabled()
            // Los filtros a la vista, como barra, en lugar de escondidos tras el botón.
            ->setFilterSlideDownDefaultStatusEnabled()
            // Lo elegido ya se ve en las pestañas y en los selectores.
            ->setFilterPillsDisabled()
            // Pestañas por estado encima de la barra de búsqueda.
            ->setConfigurableAreas([
                'before-toolbar' => 'admin.projects.partials.pestanas',
            ]);

        $this->aplicarEstiloDeTabla();
    }

    public function filters(): array
    {
        $opciones = fn (array $casos) => ['' => 'Todos'] + collect($casos)->mapWithKeys(fn ($c) => [$c->value => $c->label()])->all();

        $filtros = [];

        // En la ficha de un cliente no tiene caso filtrar por cliente.
        if (! $this->clientId) {
            $filtros[] = SelectFilter::make('Cliente', 'cliente')
                ->options(['' => 'Todos'] + Client::query()
                    ->whereIn('id', $this->visibles()->select('client_id'))
                    ->orderBy('name')->pluck('name', 'id')->all())
                ->filter(fn (Builder $q, string $valor) => $q->where('projects.client_id', (int) $valor));
        }

        return [
            ...$filtros,
            SelectFilter::make('Tipo', 'tipo')
                ->options($opciones(ProjectType::cases()))
                ->filter(fn (Builder $q, string $valor) => $q->where('projects.type', $valor)),

            SelectFilter::make('Estado', 'estado')
                ->options($opciones(ProjectStatus::cases()))
                ->filter(fn (Builder $q, string $valor) => $q->where('projects.status', $valor)),
        ];
    }

    /** Los proyectos que esta tabla puede mostrar, antes de buscar o filtrar. */
    private function visibles(): Builder
    {
        $usuario = auth()->user();

        return Project::query()
            ->when($this->clientId, fn (Builder $q) => $q->where('projects.client_id', $this->clientId))
            ->unless($usuario->veTodoElContenido(), fn (Builder $q) => $q->whereHas('creators', fn ($c) => $c->whereKey($usuario->getKey())));
    }

    /** @return array<string, int> Cuántos hay de cada estado, para las pestañas. */
    public function conteoPorEstado(): array
    {
        $porEstado = $this->visibles()->selectRaw('status, count(*) as cuantos')->groupBy('status')->pluck('cuantos', 'status');

        return ['' => (int) $porEstado->sum()] + collect(ProjectStatus::cases())
            ->mapWithKeys(fn ($e) => [$e->value => (int) ($porEstado[$e->value] ?? 0)])->all();
    }

    /** Pestaña elegida: la misma llave que el filtro «Estado». */
    public function verEstado(string $estado): void
    {
        $estado === '' ? $this->resetFilter('estado') : $this->setFilter('estado', $estado);
    }

    public function builder(): Builder
    {
        $consulta = Project::query()
            ->with(['client', 'autor:id,name', 'creators:id,name'])
            ->withCount('creators');

        if ($this->clientId) {
            $consulta->where('projects.client_id', $this->clientId);
        }

        $usuario = auth()->user();

        if (! $usuario->veTodoElContenido()) {
            $consulta->whereHas('creators', fn ($q) => $q->whereKey($usuario->getKey()));
        }

        return $consulta;
    }

    public function columns(): array
    {
        $columnas = [
            Column::make('Proyecto', 'name')
                ->sortable()
                // Busca por el nombre del proyecto o el de su cliente, con whereHas
                // en lugar de un join: así la fila conserva su propia clave.
                ->searchable(fn (Builder $consulta, string $termino) => $consulta
                    ->where('projects.name', 'like', '%'.addcslashes($termino, '%_\\').'%')
                    ->orWhereHas('client', fn (Builder $c) => $c->where('name', 'like', '%'.addcslashes($termino, '%_\\').'%')))
                ->format(fn ($valor, $fila) => view('admin.projects.partials.nombre', ['proyecto' => $fila])->render())
                ->html(),
        ];

        if (! $this->clientId) {
            $columnas[] = Column::make('Cliente')
                ->label(fn ($fila) => view('admin.projects.partials.cliente', ['cliente' => $fila->client])->render())
                ->html()
                ->collapseOnMobile();
        }

        $columnas[] = Column::make('Creador')
            ->label(fn ($fila) => view('admin.projects.partials.autor', ['proyecto' => $fila])->render())
            ->html()
            ->collapseOnMobile();

        $columnas[] = Column::make('Colaboradores')
            ->label(fn ($fila) => view('admin.projects.partials.colaboradores', ['proyecto' => $fila])->render())
            ->html()
            ->collapseOnMobile();

        return array_merge($columnas, [
            Column::make('Tipo', 'type')
                ->sortable()
                ->format(fn ($valor) => $valor
                    ? '<span class="inline-block h-6 max-w-[8.5rem] truncate whitespace-nowrap rounded-md bg-slate-100 px-2 text-xs font-medium leading-6 text-slate-700 dark:bg-slate-800 dark:text-slate-300" title="'.e($valor->label()).'">'.e($valor->label()).'</span>'
                    : '—')
                ->html()
                ->collapseOnTablet(),


            Column::make('Estado', 'status')
                ->sortable()
                ->format(fn ($valor) => view('admin.projects.partials.estado', ['estado' => $valor])->render())
                ->html(),

            Column::make('Modificado', 'updated_at')
                ->sortable()
                ->format(fn ($valor) => $valor
                    ? '<span class="whitespace-nowrap text-[13px] text-slate-600 dark:text-slate-400" title="'.e($valor->format('d/m/Y H:i')).'">'.e($valor->diffForHumans(short: true)).'</span>'
                    : '—')
                ->html()
                ->collapseOnTablet(),

            Column::make('Acciones')
                ->label(fn ($fila) => view('admin.projects.partials.acciones', ['proyecto' => $fila])->render())
                ->html(),
        ]);
    }

    public function confirmarEliminacion(int $id): void
    {
        $proyecto = Project::findOrFail($id);
        $this->authorize('delete', $proyecto);

        $this->dialog()->confirm([
            'title' => "¿Eliminar «{$proyecto->name}»?",
            'description' => 'Se borrará el proyecto con todo su contenido. Esta acción no se puede deshacer.',
            'icon' => 'warning',
            'accept' => [
                'label' => 'Sí, eliminar',
                'method' => 'eliminar',
                'params' => $id,
            ],
            'reject' => ['label' => 'Cancelar'],
        ]);
    }

    public function eliminar(int $id): void
    {
        $proyecto = Project::findOrFail($id);
        $this->authorize('delete', $proyecto);

        $nombre = $proyecto->name;
        $proyecto->delete();

        $this->notification()->success('Proyecto eliminado', $nombre);
        $this->dispatch('proyectos-cambiaron');
    }
}

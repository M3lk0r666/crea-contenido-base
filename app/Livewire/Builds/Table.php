<?php

namespace App\Livewire\Builds;

use App\Enums\OutputMode;
use App\Livewire\Concerns\EstiloDeTabla;
use App\Models\Build;
use App\Models\Client;
use Illuminate\Database\Eloquent\Builder;
use Rappasoft\LaravelLivewireTables\DataTableComponent;
use Rappasoft\LaravelLivewireTables\Views\Column;
use Rappasoft\LaravelLivewireTables\Views\Filters\SelectFilter;
use WireUi\Traits\WireUiActions;

class Table extends DataTableComponent
{
    use EstiloDeTabla;
    use WireUiActions;

    protected $model = Build::class;

    /** Cómo se agrupan los formatos en pestañas y en el filtro. */
    public const FORMATOS = [
        'pdf' => ['PDF', [OutputMode::Pdf]],
        'zip' => ['ZIP', [OutputMode::Folder, OutputMode::Markdown]],
        'html' => ['HTML autocontenido', [OutputMode::SelfContained]],
    ];

    public function configure(): void
    {
        $this->setPrimaryKey('id')
            // El paquete arma el SELECT solo con las columnas declaradas.
            ->setAdditionalSelects([
                'builds.id as id',
                'builds.project_id as project_id',
                // Sin user_id, with('user') no encuentra a nadie y todas las filas
                // decían «Usuario dado de baja».
                'builds.user_id as user_id',
                'builds.error as error',
                'builds.disk_path as disk_path',
                'builds.status as status',
                'builds.output_mode as output_mode',
                'builds.size as size',
                'builds.pages_count as pages_count',
                'builds.compressed_images as compressed_images',
                'builds.warnings as warnings',
            ])
            ->setDefaultSort('created_at', 'desc')
            ->setSearchPlaceholder('Buscar por archivo o proyecto…')
            ->setEmptyMessage('Todavía no se ha construido ningún documento.')
            ->setPerPageAccepted([10, 25, 50])
            ->setColumnSelectDisabled()
            ->setFilterLayoutSlideDown()
            ->setFilterSlideDownDefaultStatusEnabled()
            // Lo elegido ya se ve en las pestañas y en los selectores.
            ->setFilterPillsDisabled()
            ->setSortingPillsDisabled()
            ->setConfigurableAreas([
                'before-toolbar' => 'admin.builds.partials.pestanas',
            ]);

        $this->aplicarEstiloDeTabla();
    }

    public function filters(): array
    {
        return [
            SelectFilter::make('Cliente', 'cliente')
                ->options(['' => 'Todos'] + Client::query()
                    ->whereIn('id', $this->visibles()->join('projects', 'projects.id', '=', 'builds.project_id')->select('projects.client_id'))
                    ->orderBy('name')->pluck('name', 'id')->all())
                ->filter(fn (Builder $q, string $valor) => $q->whereHas('project', fn (Builder $p) => $p->where('client_id', (int) $valor))),

            SelectFilter::make('Formato', 'formato')
                ->options(['' => 'Todos'] + collect(self::FORMATOS)->map(fn ($f) => $f[0])->all())
                ->filter(fn (Builder $q, string $valor) => $this->deFormato($q, $valor)),

            SelectFilter::make('Avisos', 'avisos')
                ->options(['' => 'Todas', 'con' => 'Con avisos', 'sin' => 'Sin avisos'])
                ->filter(fn (Builder $q, string $valor) => $this->conAvisos($q, $valor === 'con')),
        ];
    }

    private function deFormato(Builder $consulta, string $formato): Builder
    {
        $modos = collect(self::FORMATOS[$formato][1] ?? [])->map->value->all();

        return $consulta->whereIn('builds.output_mode', $modos);
    }

    private function conAvisos(Builder $consulta, bool $con = true): Builder
    {
        return $con
            ? $consulta->whereNotNull('builds.warnings')->whereJsonLength('builds.warnings', '>', 0)
            : $consulta->where(fn (Builder $q) => $q->whereNull('builds.warnings')->orWhereJsonLength('builds.warnings', 0));
    }

    /** Las construcciones que esta persona puede ver, antes de buscar o filtrar. */
    private function visibles(): Builder
    {
        $usuario = auth()->user();

        return Build::query()->unless(
            $usuario->veTodoElContenido(),
            fn (Builder $q) => $q->whereIn('builds.project_id', $usuario->projects()->select('projects.id'))
        );
    }

    /** @return array<string, int> Cuántas hay en cada pestaña. */
    public function conteoPorPestana(): array
    {
        $conteo = ['' => $this->visibles()->count()];

        foreach (array_keys(self::FORMATOS) as $formato) {
            $conteo[$formato] = $this->deFormato($this->visibles(), $formato)->count();
        }

        $conteo['avisos'] = $this->conAvisos($this->visibles())->count();

        return $conteo;
    }

    /** Pestaña elegida: mueve los filtros «Formato» y «Avisos». */
    public function verPestana(string $pestana): void
    {
        if ($pestana === 'avisos') {
            $this->resetFilter('formato');
            $this->setFilter('avisos', 'con');

            return;
        }

        $this->resetFilter('avisos');
        $pestana === '' ? $this->resetFilter('formato') : $this->setFilter('formato', $pestana);
    }

    public function builder(): Builder
    {
        $consulta = Build::query()->with(['project.client', 'user']);

        $usuario = auth()->user();

        if ($usuario && ! $usuario->veTodoElContenido()) {
            $consulta->whereIn('project_id', $usuario->projects()->select('projects.id'));
        }

        return $consulta;
    }

    public function columns(): array
    {
        return [
            Column::make('Archivo', 'filename')
                ->sortable()
                ->searchable()
                ->format(fn ($valor, $fila) => view('admin.builds.partials.archivo', ['build' => $fila])->render())
                ->html(),

            Column::make('Proyecto y cliente', 'project.name')
                ->sortable()
                ->searchable()
                ->format(fn ($valor, $fila) => view('admin.builds.partials.proyecto', ['build' => $fila])->render())
                ->html()
                ->collapseOnMobile(),

            Column::make('Construida', 'created_at')
                ->sortable()
                ->format(fn ($valor, $fila) => view('admin.builds.partials.cuando', ['build' => $fila])->render())
                ->html()
                ->collapseOnTablet(),

            Column::make('Diagnóstico')
                ->label(fn ($fila) => view('admin.builds.partials.diagnostico', ['build' => $fila])->render())
                ->html()
                ->collapseOnTablet(),

            Column::make('Acciones')
                ->label(fn ($fila) => view('admin.builds.partials.acciones', ['build' => $fila])->render())
                ->html(),
        ];
    }

    public function confirmarEliminacion(int $id): void
    {
        $build = Build::findOrFail($id);
        $this->authorize('delete', $build);

        $this->dialog()->confirm([
            'title' => '¿Eliminar esta construcción?',
            'description' => 'Se borra el archivo del servidor. Lo que ya se entregó al cliente no se toca.',
            'icon' => 'error', // destructivo en rojo (R-39)
            'accept' => ['label' => 'Sí, eliminar', 'color' => 'negative', 'method' => 'eliminar', 'params' => $id],
            'reject' => ['label' => 'Cancelar'],
        ]);
    }

    public function eliminar(int $id): void
    {
        $build = Build::findOrFail($id);
        $this->authorize('delete', $build);

        $build->delete();

        $this->dispatch('construcciones-cambiaron');
        $this->notification()->success('Construcción eliminada');
    }
}

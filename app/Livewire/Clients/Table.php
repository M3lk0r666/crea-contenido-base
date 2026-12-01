<?php

namespace App\Livewire\Clients;

use App\Livewire\Concerns\EstiloDeTabla;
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

    protected $model = Client::class;

    public function configure(): void
    {
        $this->setPrimaryKey('id')
            // El paquete limita el SELECT a las columnas declaradas: aquí se piden
            // la clave y los campos que usan las vistas de las celdas.
            ->setAdditionalSelects([
                'clients.id as id',
                'clients.slug as slug',
                'clients.contact_email as contact_email',
                'clients.logo_path as logo_path',
            ])
            ->setDefaultSort('name', 'asc')
            ->setSearchPlaceholder('Buscar por cliente, contacto o correo…')
            ->setEmptyMessage('Todavía no hay clientes. Usa el botón "Nuevo cliente".')
            ->setPerPageAccepted([10, 25, 50])
            ->setColumnSelectDisabled()
            ->setFilterLayoutSlideDown();

        $this->aplicarEstiloDeTabla();
    }

    public function filters(): array
    {
        return [
            SelectFilter::make('Estado', 'estado')
                ->options(['' => 'Todos', 'activos' => 'Activos', 'inactivos' => 'Inactivos'])
                ->filter(fn (Builder $q, string $valor) => $q->where('clients.is_active', $valor === 'activos')),
        ];
    }

    public function builder(): Builder
    {
        return Client::query()->withCount('projects');
    }

    public function columns(): array
    {
        return [
            Column::make('Cliente', 'name')
                ->sortable()
                ->searchable()
                ->format(fn ($valor, $fila) => view('admin.clients.partials.nombre', ['cliente' => $fila])->render())
                ->html(),

            Column::make('Contacto', 'contact_name')
                ->sortable()
                ->searchable(fn (Builder $q, string $texto) => $q
                    ->orWhere('clients.contact_name', 'like', '%'.addcslashes($texto, '%_\\').'%')
                    ->orWhere('clients.contact_email', 'like', '%'.addcslashes($texto, '%_\\').'%'))
                ->format(fn ($valor, $fila) => view('admin.clients.partials.contacto', ['cliente' => $fila])->render())
                ->html()
                ->collapseOnMobile(),

            // Viene de withCount(), no es una columna real: por eso es "label" y no ordenable.
            Column::make('Proyectos')
                ->label(fn ($fila) => view('admin.clients.partials.proyectos', ['total' => (int) $fila->projects_count])->render())
                ->html()
                ->collapseOnTablet(),

            Column::make('Estado', 'is_active')
                ->sortable()
                ->format(fn ($valor) => view('admin.clients.partials.estado', ['activo' => (bool) $valor])->render())
                ->html()
                ->collapseOnTablet(),

            Column::make('Acciones')
                ->label(fn ($fila) => view('admin.clients.partials.acciones', ['cliente' => $fila])->render())
                ->html(),
        ];
    }

    public function confirmarEliminacion(int $id): void
    {
        $cliente = Client::withCount('projects')->findOrFail($id);
        $this->authorize('delete', $cliente);

        $aviso = $cliente->projects_count > 0
            ? "Se eliminarán también sus {$cliente->projects_count} proyecto(s) y todo su contenido."
            : 'Esta acción no se puede deshacer.';

        $this->dialog()->confirm([
            'title' => "¿Eliminar a {$cliente->name}?",
            'description' => $aviso,
            // Solo presentación (fase 6.5.2): icono y botón en el color destructivo.
            'icon' => 'error',
            'accept' => [
                'label' => 'Sí, eliminar',
                'method' => 'eliminar',
                'params' => $id,
                'color' => 'negative',
            ],
            'reject' => ['label' => 'Cancelar'],
        ]);
    }

    public function eliminar(int $id): void
    {
        $cliente = Client::findOrFail($id);
        $this->authorize('delete', $cliente);

        $nombre = $cliente->name;
        $cliente->delete();

        $this->notification()->success('Cliente eliminado', "Se eliminó {$nombre}.");
        $this->dispatch('clientes-cambiaron');
    }
}

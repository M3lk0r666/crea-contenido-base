<?php

namespace App\Livewire\Users;

use App\Livewire\Concerns\EstiloDeTabla;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Rappasoft\LaravelLivewireTables\DataTableComponent;
use Rappasoft\LaravelLivewireTables\Views\Column;
use WireUi\Traits\WireUiActions;

class Table extends DataTableComponent
{
    use EstiloDeTabla;
    use WireUiActions;

    protected $model = User::class;

    public function configure(): void
    {
        $this->setPrimaryKey('id')
            // El paquete limita el SELECT a las columnas declaradas.
            ->setAdditionalSelects(['users.id as id'])
            ->setDefaultSort('name', 'asc')
            ->setSearchPlaceholder('Buscar por nombre o correo…')
            ->setEmptyMessage('No hay usuarios.')
            ->setPerPageAccepted([10, 25, 50])
            ->setColumnSelectDisabled();

        $this->aplicarEstiloDeTabla();
    }

    public function builder(): Builder
    {
        return User::query()->with('roles')->withCount('projects');
    }

    public function columns(): array
    {
        return [
            Column::make('Usuario', 'name')
                ->sortable()
                ->searchable()
                ->format(fn ($valor, $fila) => view('admin.users.partials.nombre', ['usuario' => $fila])->render())
                ->html(),

            Column::make('Correo', 'email')
                ->sortable()
                ->searchable()
                ->collapseOnMobile(),

            Column::make('Rol')
                ->label(fn ($fila) => view('admin.users.partials.rol', ['usuario' => $fila])->render())
                ->html(),

            // Viene de withCount(), no es una columna real: por eso es "label" y no ordenable.
            Column::make('Proyectos')
                ->label(fn ($fila) => $fila->hasRole('admin')
                    ? '<span class="text-sm text-gray-500">todos</span>'
                    : '<span class="inline-flex items-center justify-center min-w-7 px-2 py-0.5 rounded-full bg-gray-100 text-gray-700 text-sm">'.(int) $fila->projects_count.'</span>')
                ->html()
                ->collapseOnTablet(),

            Column::make('Acciones')
                ->label(fn ($fila) => view('admin.users.partials.acciones', ['usuario' => $fila])->render())
                ->html(),
        ];
    }

    public function confirmarEliminacion(int $id): void
    {
        $usuario = User::findOrFail($id);
        $this->authorize('delete', $usuario);

        $this->dialog()->confirm([
            'title' => "¿Eliminar a {$usuario->name}?",
            'description' => 'Perderá el acceso al sistema. El contenido que creó no se borra.',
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
        $usuario = User::findOrFail($id);
        $this->authorize('delete', $usuario);

        $nombre = $usuario->name;
        $usuario->delete();

        $this->notification()->success('Usuario eliminado', $nombre);
    }
}

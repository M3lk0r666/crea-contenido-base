<?php

namespace App\Livewire\Users;

use App\Livewire\Concerns\EstiloDeTabla;
use App\Models\User;
use App\Support\CuentaProtegida;
use Illuminate\Support\Facades\DB;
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
            ->setAdditionalSelects(['users.id as id', 'users.profile_photo_path'])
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

            // Presentación (fase 6.7.1): un correo largo parte la línea en vez de ensanchar la tabla.
            Column::make('Correo', 'email')
                ->sortable()
                ->searchable()
                ->format(fn ($valor) => '<span class="block max-w-[20rem] text-ui-body-md text-ui-on-surface [overflow-wrap:anywhere]">'.e($valor).'</span>')
                ->html()
                ->collapseOnMobile(),

            Column::make('Rol')
                ->label(fn ($fila) => view('admin.users.partials.rol', ['usuario' => $fila])->render())
                ->html(),

            // Viene de withCount(), no es una columna real: por eso es "label" y no ordenable.
            // Presentación Editorial Sand (fase 6.7.1): mismas reglas y datos, solo cambian las clases.
            Column::make('Proyectos')
                ->label(fn ($fila) => $fila->hasRole('admin')
                    ? '<span class="text-ui-body-sm text-ui-on-surface-muted">Todos</span>'
                    : '<span class="ui-insignia min-w-7 justify-center tabular-nums">'.(int) $fila->projects_count.'<span class="sr-only"> proyectos</span></span>')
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

        /*
         * T-51 (fase 6.7.1.1): una baja nunca deja el sistema sin
         * administradores. Hoy no puede pasar con una sola persona (nadie se
         * borra a sí mismo), pero sí con dos administradores eliminándose el
         * uno al otro al mismo tiempo: serializar() los pone en fila y el
         * segundo ve que ya no queda nadie más.
         */
        $eliminado = DB::transaction(function () use ($usuario) {
            CuentaProtegida::serializar();

            if (CuentaProtegida::quedariaSinAdministradores($usuario)) {
                return false;
            }

            $usuario->delete();

            return true;
        });

        if (! $eliminado) {
            $this->notification()->error(
                'No se eliminó',
                'Es la única cuenta de administrador que queda: sin ella nadie podría administrar el portal.'
            );

            return;
        }

        $this->notification()->success('Usuario eliminado', $nombre);
    }
}

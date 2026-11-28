<?php

namespace App\Livewire\Projects;

use App\Enums\ProjectStatus;
use App\Models\Build;
use App\Models\Project;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Las cifras bajo la lista de proyectos. Cuentan solo lo que la persona
 * puede ver: un creador, sus proyectos.
 */
class Resumen extends Component
{
    #[On('proyectos-cambiaron')]
    public function actualizar(): void
    {
        // Basta con volver a dibujar.
    }

    public function render()
    {
        $usuario = auth()->user();

        $visibles = Project::query()->unless(
            $usuario->veTodoElContenido(),
            fn (Builder $q) => $q->whereHas('creators', fn (Builder $c) => $c->whereKey($usuario->getKey()))
        );

        $porEstado = (clone $visibles)->selectRaw('status, count(*) as cuantos')->groupBy('status')->pluck('cuantos', 'status');
        $de = fn (ProjectStatus $e) => (int) ($porEstado[$e->value] ?? 0);

        return view('livewire.projects.resumen', [
            'total' => (int) $porEstado->sum(),
            'enEdicion' => $de(ProjectStatus::EnEdicion),
            'listos' => $de(ProjectStatus::Listo),
            'entregados' => $de(ProjectStatus::Entregado),
            'construidosEsteMes' => Build::whereIn('project_id', (clone $visibles)->select('id'))
                ->where('created_at', '>=', now()->startOfMonth())
                ->distinct('project_id')->count('project_id'),
        ]);
    }
}

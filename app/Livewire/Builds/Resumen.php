<?php

namespace App\Livewire\Builds;

use App\Enums\BuildStatus;
use App\Models\Build;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Las cifras bajo la lista de construcciones. Cuentan solo lo que la persona
 * puede ver: un creador, las de sus proyectos.
 */
class Resumen extends Component
{
    #[On('construcciones-cambiaron')]
    public function actualizar(): void
    {
        // Basta con volver a dibujar.
    }

    public function render()
    {
        $usuario = auth()->user();

        $visibles = fn () => Build::query()->unless(
            $usuario->veTodoElContenido(),
            fn (Builder $q) => $q->whereIn('project_id', $usuario->projects()->select('projects.id'))
        );

        $listas = $visibles()->where('status', BuildStatus::Lista);

        return view('livewire.builds.resumen', [
            'total' => $visibles()->count(),
            'hoy' => $visibles()->where('created_at', '>=', now()->startOfDay())->count(),
            'bytes' => (int) (clone $listas)->sum('size'),
            'reducidas' => (clone $listas)->where('compressed_images', true)->count(),
            'proyectos' => (clone $listas)->distinct('project_id')->count('project_id'),
            'esteMes' => (clone $listas)->where('created_at', '>=', now()->startOfMonth())->distinct('project_id')->count('project_id'),
        ]);
    }
}

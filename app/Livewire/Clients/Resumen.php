<?php

namespace App\Livewire\Clients;

use App\Enums\ProjectStatus;
use App\Models\Client;
use App\Models\Project;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Las cuatro cifras de la lista de clientes.
 *
 * Los clientes se cuentan todos (la lista los muestra todos); los proyectos
 * solo los que la persona puede ver, con la misma regla que el panel.
 */
class Resumen extends Component
{
    #[On('clientes-cambiaron')]
    public function actualizar(): void
    {
        // Basta con volver a dibujar.
    }

    public function render()
    {
        $usuario = auth()->user();

        $proyectos = Project::query()->unless(
            $usuario->veTodoElContenido(),
            fn (Builder $q) => $q->whereHas('creators', fn (Builder $c) => $c->whereKey($usuario->getKey()))
        );

        $total = Client::count();
        $activos = Client::where('is_active', true)->count();

        return view('livewire.clients.resumen', [
            'total' => $total,
            'activos' => $activos,
            'porcentaje' => $total ? (int) round($activos * 100 / $total) : 0,
            'proyectos' => (clone $proyectos)->count(),
            'enEdicion' => (clone $proyectos)->where('status', ProjectStatus::EnEdicion->value)->count(),
        ]);
    }
}

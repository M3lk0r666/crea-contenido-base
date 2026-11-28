<?php

namespace App\Livewire;

use App\Models\Client;
use App\Models\Page;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Livewire\Component;

/**
 * El buscador de la barra superior.
 *
 * Solo encuentra lo que la persona ya podría abrir: un creador no debe
 * enterarse por aquí de clientes o páginas de proyectos que no son suyos.
 */
class Buscador extends Component
{
    public string $q = '';

    private const POR_GRUPO = 5;

    /** @return array<int, array{grupo: string, titulo: string, detalle: ?string, url: string, icono: string}> */
    public function resultados(): array
    {
        $texto = trim($this->q);

        if (mb_strlen($texto) < 2) {
            return [];
        }

        /** @var User $usuario */
        $usuario = auth()->user();
        $patron = '%'.addcslashes($texto, '%_\\').'%';
        $visibles = $this->proyectosVisibles($usuario);

        return [
            ...$this->clientes($usuario, $patron, $visibles),
            ...$this->proyectos($usuario, $patron, $visibles),
            ...$this->paginas($usuario, $patron, $visibles),
        ];
    }

    /** La misma regla que la tabla de proyectos y el panel. */
    private function proyectosVisibles(User $usuario): Builder
    {
        return Project::query()->unless(
            $usuario->veTodoElContenido(),
            fn (Builder $q) => $q->whereHas('creators', fn (Builder $c) => $c->whereKey($usuario->getKey()))
        );
    }

    private function clientes(User $usuario, string $patron, Builder $visibles): array
    {
        if (! $usuario->can('viewAny', Client::class)) {
            return [];
        }

        return Client::query()
            ->unless($usuario->veTodoElContenido(), fn (Builder $q) => $q->whereIn('id', (clone $visibles)->select('client_id')))
            ->where('name', 'like', $patron)
            ->orderBy('name')
            ->limit(self::POR_GRUPO)
            ->get()
            ->filter(fn (Client $c) => $usuario->can('view', $c))
            ->map(fn (Client $c) => [
                'grupo' => 'Clientes',
                'titulo' => $c->name,
                'detalle' => null,
                'url' => route('admin.clients.show', $c),
                'icono' => 'ri-building-2-line',
            ])->values()->all();
    }

    private function proyectos(User $usuario, string $patron, Builder $visibles): array
    {
        return (clone $visibles)
            ->with('client')
            ->where(fn (Builder $q) => $q
                ->where('name', 'like', $patron)
                ->orWhere('subtitle', 'like', $patron)
                ->orWhereHas('client', fn (Builder $c) => $c->where('name', 'like', $patron)))
            ->latest('updated_at')
            ->limit(self::POR_GRUPO)
            ->get()
            ->filter(fn (Project $p) => $usuario->can('view', $p))
            ->map(fn (Project $p) => [
                'grupo' => 'Proyectos',
                'titulo' => $p->name,
                'detalle' => $p->client?->name,
                'url' => route('admin.projects.show', $p),
                'icono' => 'ri-book-2-line',
            ])->values()->all();
    }

    private function paginas(User $usuario, string $patron, Builder $visibles): array
    {
        return Page::query()
            ->with('section.project')
            ->whereHas('section', fn (Builder $q) => $q->whereIn('project_id', (clone $visibles)->select('id')))
            ->where('title', 'like', $patron)
            ->latest('updated_at')
            ->limit(self::POR_GRUPO)
            ->get()
            ->map(function (Page $p) use ($usuario) {
                $proyecto = $p->section?->project;

                $url = match (true) {
                    $usuario->can('update', $p) => route('admin.pages.edit', $p),
                    $proyecto && $usuario->can('view', $proyecto) => route('admin.projects.show', $proyecto),
                    default => null,
                };

                return $url ? [
                    'grupo' => 'Páginas',
                    'titulo' => $p->title,
                    'detalle' => $proyecto?->name,
                    'url' => $url,
                    'icono' => 'ri-file-text-line',
                ] : null;
            })->filter()->values()->all();
    }

    public function render()
    {
        return view('livewire.buscador', [
            'grupos' => collect($this->resultados())->groupBy('grupo'),
        ]);
    }
}

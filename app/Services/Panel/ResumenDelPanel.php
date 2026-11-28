<?php

namespace App\Services\Panel;

use App\Enums\PageStatus;
use App\Enums\ProjectStatus;
use App\Models\Build;
use App\Models\Client;
use App\Models\Page;
use App\Models\PageComment;
use App\Models\PageVersion;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Los números del panel.
 *
 * Todo se cuenta sobre lo que la persona puede ver: un creador solo tiene
 * delante sus proyectos, así que sus cifras no pueden incluir los demás.
 */
class ResumenDelPanel
{
    /** @return array<string, mixed> */
    public function para(User $usuario): array
    {
        $proyectos = $this->proyectosVisibles($usuario)->pluck('id');

        return [
            'clientes' => $this->clientes($usuario, $proyectos),
            'proyectos' => $this->proyectos($usuario),
            'paginas' => $this->paginas($proyectos),
            'construcciones' => $this->construcciones($proyectos),
            'recientes' => $this->recientes($usuario),
            'ultimasConstrucciones' => $this->ultimasConstrucciones($proyectos),
            'actividad' => $this->actividad($proyectos),
        ];
    }

    /** La misma regla que usa la tabla de proyectos. */
    private function proyectosVisibles(User $usuario): Builder
    {
        return Project::query()->unless(
            $usuario->veTodoElContenido(),
            fn (Builder $q) => $q->whereHas('creators', fn (Builder $c) => $c->whereKey($usuario->getKey()))
        );
    }

    /** @param  Collection<int, int>  $proyectos */
    private function clientes(User $usuario, Collection $proyectos): array
    {
        $consulta = Client::query()->unless(
            $usuario->veTodoElContenido(),
            fn (Builder $q) => $q->whereIn('id', Project::whereIn('id', $proyectos)->select('client_id'))
        );

        return [
            'total' => (clone $consulta)->count(),
            'nuevos' => (clone $consulta)->where('created_at', '>=', now()->startOfMonth())->count(),
        ];
    }

    private function proyectos(User $usuario): array
    {
        $porEstado = $this->proyectosVisibles($usuario)
            ->selectRaw('status, count(*) as cuantos')
            ->groupBy('status')
            ->pluck('cuantos', 'status');

        $de = fn (ProjectStatus $estado) => (int) ($porEstado[$estado->value] ?? 0);

        return [
            'total' => (int) $porEstado->sum(),
            'enEdicion' => $de(ProjectStatus::EnEdicion),
            'listos' => $de(ProjectStatus::Listo),
            'entregados' => $de(ProjectStatus::Entregado),
        ];
    }

    /** @param  Collection<int, int>  $proyectos */
    private function paginas(Collection $proyectos): array
    {
        $porEstado = Page::query()
            ->whereHas('section', fn (Builder $q) => $q->whereIn('project_id', $proyectos))
            ->selectRaw('status, count(*) as cuantas')
            ->groupBy('status')
            ->pluck('cuantas', 'status');

        $publicadas = (int) ($porEstado[PageStatus::Publicada->value] ?? 0);
        $borradores = (int) ($porEstado[PageStatus::Borrador->value] ?? 0);

        return [
            'total' => $publicadas + $borradores,
            'publicadas' => $publicadas,
            'borradores' => $borradores,
        ];
    }

    /** @param  Collection<int, int>  $proyectos */
    private function construcciones(Collection $proyectos): array
    {
        $consulta = Build::query()->whereIn('project_id', $proyectos);

        return [
            'total' => (clone $consulta)->count(),
            // Lo que ocupan en disco: nadie las borra todavía, así que conviene
            // tenerlo a la vista.
            'bytes' => (int) (clone $consulta)->sum('size'),
            'ultima' => (clone $consulta)->latest()->first()?->created_at,
            'legible' => $this->enLegible((int) (clone $consulta)->sum('size')),
        ];
    }

    /** Los bytes como los lee una persona. */
    private function enLegible(int $bytes): string
    {
        if ($bytes < 1024) {
            return $bytes.' B';
        }

        $unidades = ['KB', 'MB', 'GB'];
        $valor = $bytes / 1024;
        $i = 0;

        while ($valor >= 1024 && $i < count($unidades) - 1) {
            $valor /= 1024;
            $i++;
        }

        return number_format($valor, $valor < 10 ? 1 : 0).' '.$unidades[$i];
    }

    /** @return Collection<int, Project> */
    private function recientes(User $usuario): Collection
    {
        return $this->proyectosVisibles($usuario)
            ->with('client')
            ->withCount('builds')
            ->latest('updated_at')
            ->take(8)
            ->get();
    }

    /**
     * @param  Collection<int, int>  $proyectos
     * @return Collection<int, Build>
     */
    private function ultimasConstrucciones(Collection $proyectos): Collection
    {
        return Build::query()
            ->whereIn('project_id', $proyectos)
            ->with(['project', 'user'])
            ->latest()
            ->take(5)
            ->get();
    }

    /**
     * Lo último que pasó en los proyectos visibles: páginas guardadas o
     * restauradas, notas de revisión y construcciones, en una sola línea de
     * tiempo. Sale del historial que ya se guarda; no hay bitácora aparte.
     *
     * @param  Collection<int, int>  $proyectos
     * @return Collection<int, array{tipo: string, titulo: string, detalle: string, cuando: \Illuminate\Support\Carbon, url: ?string, descarga: ?string}>
     */
    public function actividad(Collection $proyectos, int $cuantos = 6): Collection
    {
        $dePaginas = fn (Builder $q) => $q->whereHas('page.section', fn (Builder $s) => $s->whereIn('project_id', $proyectos));

        $versiones = PageVersion::query()
            ->tap($dePaginas)
            ->with(['page', 'user'])
            ->latest('created_at')
            ->take($cuantos)
            ->get()
            ->map(fn (PageVersion $v) => [
                'tipo' => $v->esRestauracion() ? 'restauracion' : 'edicion',
                'titulo' => ($v->esRestauracion() ? 'Página restaurada: ' : 'Página editada: ').($v->page?->title ?? '—'),
                'detalle' => $v->autor(),
                'cuando' => $v->created_at,
                'url' => $v->page ? route('admin.pages.edit', $v->page) : null,
                'descarga' => null,
            ]);

        $notas = PageComment::query()
            ->tap($dePaginas)
            ->with(['page', 'user'])
            ->latest()
            ->take($cuantos)
            ->get()
            ->map(fn (PageComment $c) => [
                'tipo' => 'comentario',
                'titulo' => 'Nota de revisión: '.($c->page?->title ?? '—'),
                'detalle' => $c->autor(),
                'cuando' => $c->created_at,
                'url' => $c->page ? route('admin.pages.edit', $c->page) : null,
                'descarga' => null,
            ]);

        $construcciones = Build::query()
            ->whereIn('project_id', $proyectos)
            ->with(['project', 'user'])
            ->latest()
            ->take($cuantos)
            ->get()
            ->map(fn (Build $b) => [
                'tipo' => 'construccion',
                'titulo' => 'Construcción: '.($b->project?->name ?? 'Proyecto eliminado'),
                'detalle' => $b->output_mode->label().' · '.$b->tamanoLegible().($b->user ? ' · '.$b->user->name : ''),
                'cuando' => $b->created_at,
                'url' => null,
                'descarga' => $b->estaLista() ? route('admin.builds.download', $b) : null,
            ]);

        return $versiones->concat($notas)->concat($construcciones)
            ->sortByDesc('cuando')
            ->take($cuantos)
            ->values();
    }
}

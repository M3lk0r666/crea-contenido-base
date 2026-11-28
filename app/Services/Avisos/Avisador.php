<?php

namespace App\Services\Avisos;

use App\Models\Build;
use App\Models\PageComment;
use App\Models\Project;
use App\Models\User;
use App\Notifications\Aviso;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Notification;
use Throwable;

/**
 * Decide quién se entera de qué.
 *
 * Reglas: se avisa a los creadores del proyecto y a los administradores,
 * nunca a quien hizo la acción. Un aviso que falla no debe tumbar lo que la
 * persona estaba haciendo (guardar, comentar, construir): se reporta y ya.
 */
class Avisador
{
    /** A quien se agregó a un proyecto. */
    public function asignados(Project $proyecto, array $usuariosIds, ?User $actor): void
    {
        $this->enviar(
            User::whereIn('id', $usuariosIds)->get(),
            $actor,
            new Aviso(
                clase: 'asignacion',
                titulo: 'Te agregaron a un proyecto',
                texto: $proyecto->name.($actor ? ' · por '.$actor->name : ''),
                url: route('admin.projects.show', $proyecto),
                icono: 'ri-user-add-line',
            )
        );
    }

    /** Nota de revisión nueva en una página. */
    public function comentario(PageComment $comentario, ?User $actor): void
    {
        $pagina = $comentario->page()->with('section.project')->first();
        $proyecto = $pagina?->section?->project;

        if (! $pagina || ! $proyecto) {
            return;
        }

        $this->enviar(
            $this->interesados($proyecto),
            $actor,
            new Aviso(
                clase: 'comentario',
                titulo: 'Nota de revisión en «'.$pagina->title.'»',
                texto: ($actor?->name ?? 'Alguien').': '.str($comentario->body)->squish()->limit(80),
                url: route('admin.pages.edit', $pagina),
                icono: 'ri-chat-3-line',
            )
        );
    }

    /** Construcción terminada. */
    public function construccion(Build $construccion, ?User $actor): void
    {
        $proyecto = $construccion->project;

        if (! $proyecto) {
            return;
        }

        $this->enviar(
            $this->interesados($proyecto),
            $actor,
            new Aviso(
                clase: 'construccion',
                titulo: 'Se construyó «'.$proyecto->name.'»',
                texto: $construccion->output_mode->label().' · '.$construccion->tamanoLegible()
                    .($actor ? ' · por '.$actor->name : ''),
                url: route('admin.builds.index'),
                icono: 'ri-archive-2-line',
            )
        );
    }

    /** Creadores del proyecto y administradores. */
    private function interesados(Project $proyecto): Collection
    {
        return $proyecto->creators()->get()
            ->merge(User::whereHas('roles', fn ($q) => $q->where('name', 'admin'))->get())
            ->unique('id');
    }

    private function enviar(Collection $usuarios, ?User $actor, Aviso $aviso): void
    {
        $destino = $usuarios->reject(fn (User $u) => $actor && $u->is($actor))->values();

        if ($destino->isEmpty()) {
            return;
        }

        try {
            Notification::send($destino, $aviso);
        } catch (Throwable $error) {
            report($error);
        }
    }
}

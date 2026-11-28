<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\User;

class ProjectPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('proyectos.ver');
    }

    /** Un creador solo ve los proyectos que tiene asignados. */
    public function view(User $user, Project $project): bool
    {
        return $user->can('proyectos.ver') && $user->puedeVerProyecto($project);
    }

    public function create(User $user): bool
    {
        return $user->can('proyectos.crear');
    }

    public function update(User $user, Project $project): bool
    {
        return $user->can('proyectos.editar') && $user->puedeVerProyecto($project);
    }

    public function delete(User $user, Project $project): bool
    {
        return $user->can('proyectos.eliminar') && $user->puedeVerProyecto($project);
    }

    /** Abrir el documento completo tal como lo verá el cliente. */
    public function preview(User $user, Project $project): bool
    {
        return $user->can('documentos.previsualizar') && $user->puedeVerProyecto($project);
    }

    /** Editar el contenido (secciones, categorías y páginas) del proyecto. */
    public function editContent(User $user, Project $project): bool
    {
        return $user->can('contenido.editar') && $user->puedeVerProyecto($project);
    }

    public function build(User $user, Project $project): bool
    {
        return $user->can('construcciones.generar') && $user->puedeVerProyecto($project);
    }
}

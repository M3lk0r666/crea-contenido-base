<?php

namespace App\Policies;

use App\Models\Section;
use App\Models\User;

/**
 * El contenido lo trabaja quien tenga el proyecto asignado.
 * El admin pasa por Gate::before.
 */
class SectionPolicy
{
    public function view(User $user, Section $section): bool
    {
        return $user->can('contenido.ver') && $user->puedeVerProyecto($section->project);
    }

    public function create(User $user): bool
    {
        return $user->can('contenido.crear');
    }

    public function update(User $user, Section $section): bool
    {
        return $user->can('contenido.editar') && $user->puedeVerProyecto($section->project);
    }

    public function delete(User $user, Section $section): bool
    {
        return $user->can('contenido.eliminar') && $user->puedeVerProyecto($section->project);
    }
}

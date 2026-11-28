<?php

namespace App\Policies;

use App\Models\Build;
use App\Models\User;

/** El admin pasa por Gate::before; esto describe al resto de los roles. */
class BuildPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('construcciones.generar') || $user->can('construcciones.descargar');
    }

    public function view(User $user, Build $build): bool
    {
        return $user->can('construcciones.descargar') && $user->puedeVerProyecto($build->project);
    }

    public function download(User $user, Build $build): bool
    {
        return $this->view($user, $build);
    }

    public function delete(User $user, Build $build): bool
    {
        return $user->can('construcciones.generar') && $user->puedeVerProyecto($build->project);
    }
}

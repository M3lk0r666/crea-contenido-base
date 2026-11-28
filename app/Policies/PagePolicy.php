<?php

namespace App\Policies;

use App\Models\Page;
use App\Models\User;

class PagePolicy
{
    public function view(User $user, Page $page): bool
    {
        return $user->can('contenido.ver') && $user->puedeVerProyecto($page->section->project);
    }

    public function create(User $user): bool
    {
        return $user->can('contenido.crear');
    }

    public function update(User $user, Page $page): bool
    {
        return $user->can('contenido.editar') && $user->puedeVerProyecto($page->section->project);
    }

    public function delete(User $user, Page $page): bool
    {
        return $user->can('contenido.eliminar') && $user->puedeVerProyecto($page->section->project);
    }
}

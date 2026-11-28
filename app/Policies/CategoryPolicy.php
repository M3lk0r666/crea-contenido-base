<?php

namespace App\Policies;

use App\Models\Category;
use App\Models\User;

class CategoryPolicy
{
    public function view(User $user, Category $category): bool
    {
        return $user->can('contenido.ver') && $user->puedeVerProyecto($category->section->project);
    }

    public function create(User $user): bool
    {
        return $user->can('contenido.crear');
    }

    public function update(User $user, Category $category): bool
    {
        return $user->can('contenido.editar') && $user->puedeVerProyecto($category->section->project);
    }

    public function delete(User $user, Category $category): bool
    {
        return $user->can('contenido.eliminar') && $user->puedeVerProyecto($category->section->project);
    }
}

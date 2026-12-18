<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('usuarios.ver');
    }

    public function view(User $user, User $model): bool
    {
        return $user->can('usuarios.ver');
    }

    public function create(User $user): bool
    {
        return $user->can('usuarios.crear');
    }

    /**
     * La cuenta Super Admin (fase 6.7.1.1) solo la edita ella misma, y desde
     * Usuarios solo su nombre y correo (el formulario no le cambia rol ni
     * contraseña). Ningún administrador la toca. Gate::before deja que esta
     * política decida cuando el objetivo es una cuenta protegida.
     */
    public function update(User $user, User $model): bool
    {
        if ($model->esSuperAdmin()) {
            return $user->is($model);
        }

        return $user->can('usuarios.editar');
    }

    /** Nadie puede borrarse a sí mismo, y la cuenta Super Admin no se borra desde el portal. */
    public function delete(User $user, User $model): bool
    {
        if ($model->esSuperAdmin()) {
            return false;
        }

        return $user->can('usuarios.eliminar') && $user->isNot($model);
    }
}

<?php

namespace Database\Seeders;

use App\Support\CuentaProtegida;
use App\Support\PermisosDelSistema;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Roles y permisos de arranque. El catálogo vive en PermisosDelSistema y se
 * administra desde /admin/roles; aquí solo se deja el estado inicial.
 *
 * Al volver a sembrar no se pisa lo que el administrador haya ajustado en esa
 * pantalla: solo se agregan los permisos que falten en la base.
 */
class RolesSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (PermisosDelSistema::todos() as $permiso) {
            Permission::findOrCreate($permiso, 'web');
        }

        $admin = Role::findOrCreate(PermisosDelSistema::ROL_TOTAL, 'web');
        $admin->syncPermissions(PermisosDelSistema::todos());

        $creador = Role::findOrCreate('creador', 'web');

        // Un rol que ya tiene permisos asignados se respeta tal como quedó.
        if ($creador->permissions->isEmpty()) {
            $creador->syncPermissions(PermisosDelSistema::porOmision('creador'));
        }

        // Fase 6.7.1.1: el rol de la cuenta Super Admin. Sin permisos propios
        // (su acceso viene del rol admin, que la cuenta también tiene) y sin
        // asignarlo a nadie: eso solo lo hace «php artisan user:super-admin».
        Role::findOrCreate(CuentaProtegida::ROL, 'web');

        $this->command?->info(
            'Roles: admin ('.count(PermisosDelSistema::todos()).' permisos), '.
            'creador ('.$creador->permissions()->count().').'
        );
    }
}

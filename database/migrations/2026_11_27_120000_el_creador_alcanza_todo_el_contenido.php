<?php

use App\Support\PermisosDelSistema;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * El creador alcanza todo el contenido; la administración se queda en admin.
 *
 * Dos decisiones del 27/11/2026, tomadas por Alberto:
 *
 * 1. **Esto es un taller compartido.** Quien entra al panel ve todos los
 *    clientes y todos los proyectos. El filtro por asignación se retiró; su
 *    interruptor es `User::veTodoElContenido()`.
 *
 * 2. **Usuarios, configuración y roles son solo de admin.** Sus pantallas ya
 *    estaban tras `role:admin`, así que los permisos `usuarios.*`,
 *    `configuracion.gestionar` y `roles.gestionar` nunca podían ejercerse
 *    desde otro rol: eran casillas que se marcaban y no hacían nada. Salen
 *    del catálogo. El admin no los necesita porque entra por `Gate::before`.
 *
 * Esta migración pone al día la base: al rol «creador» le da lo que ahora le
 * corresponde, y borra las filas de permisos que dejaron de existir.
 *
 * **Al rol creador se le agregan permisos, no se le quitan.** Si alguien
 * había ajustado ese rol a mano, lo suyo se conserva.
 */
return new class extends Migration
{
    /** Los que dejaron de tener sentido fuera de admin. */
    private const RETIRADOS = [
        'usuarios.ver',
        'usuarios.crear',
        'usuarios.editar',
        'usuarios.eliminar',
        'configuracion.gestionar',
        'roles.gestionar',
    ];

    public function up(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        // Los permisos nuevos tienen que existir antes de asignarlos.
        foreach (PermisosDelSistema::todos() as $permiso) {
            Permission::findOrCreate($permiso, 'web');
        }

        $creador = Role::where('name', 'creador')->where('guard_name', 'web')->first();

        if ($creador) {
            $tiene = $creador->permissions->pluck('name')->all();
            $creador->syncPermissions(
                array_values(array_unique(array_merge($tiene, PermisosDelSistema::todos())))
            );
        }

        // El admin se queda con el catálogo al día, por prolijidad: de todas
        // formas pasa por Gate::before.
        Role::where('name', PermisosDelSistema::ROL_TOTAL)->where('guard_name', 'web')
            ->first()?->syncPermissions(PermisosDelSistema::todos());

        // Y se van los que ya no están en el catálogo. Borrar la fila
        // deshace también las asignaciones a cualquier rol que los tuviera.
        Permission::whereIn('name', self::RETIRADOS)->get()->each->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (self::RETIRADOS as $permiso) {
            Permission::findOrCreate($permiso, 'web');
        }

        // El admin vuelve a tenerlos; a quién más se los habían dado no se
        // puede saber, así que eso no se reconstruye.
        Role::where('name', PermisosDelSistema::ROL_TOTAL)->where('guard_name', 'web')
            ->first()?->givePermissionTo(self::RETIRADOS);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};

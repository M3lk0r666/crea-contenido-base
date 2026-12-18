<?php

namespace Tests\Feature;

use App\Livewire\Roles\Permissions;
use App\Models\Page;
use App\Models\Project;
use App\Models\Section;
use App\Models\User;
use App\Support\PermisosDelSistema;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/**
 * La pantalla de roles y permisos. Lo que más importa no es que guarde, sino
 * que lo guardado gobierne: al quitar una casilla, la acción deja de poderse
 * hacer en el portal.
 */
class RolesYPermisosTest extends TestCase
{
    use RefreshDatabase;

    private function usuario(string $rol): User
    {
        $this->seed(RolesSeeder::class);

        return User::factory()->create()->assignRole($rol);
    }

    /** Cambia los permisos del rol creador y deja todo listo para consultarlos. */
    private function permisosDelCreador(array $permisos): void
    {
        Role::findByName('creador', 'web')->syncPermissions($permisos);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /** Un proyecto asignado al usuario, con una página dentro. */
    private function proyectoDe(User $usuario): Project
    {
        $proyecto = Project::factory()->create();
        $proyecto->creators()->attach($usuario);

        $seccion = Section::factory()->create(['project_id' => $proyecto->id]);
        Page::factory()->create(['section_id' => $seccion->id]);

        return $proyecto;
    }

    public function test_solo_el_administrador_entra_a_roles_y_permisos(): void
    {
        $this->actingAs($this->usuario('admin'))
            ->get(route('admin.roles.index'))
            ->assertOk()
            ->assertSee('Permisos por módulo');

        $this->actingAs($this->usuario('creador'))
            ->get(route('admin.roles.index'))
            ->assertForbidden();
    }

    public function test_la_pantalla_abre_con_los_permisos_que_tiene_el_rol(): void
    {
        $componente = Livewire::actingAs($this->usuario('admin'))
            ->test(Permissions::class)
            ->assertSet('rol', 'creador');

        $this->assertContains('contenido.editar', $componente->get('permisos'));
        // La administración del sistema no está en el catálogo: es solo de admin.
        $this->assertNotContains('usuarios.crear', $componente->get('permisos'));
        $this->assertNotContains('roles.gestionar', $componente->get('permisos'));
    }

    public function test_guardar_deja_al_rol_con_lo_marcado(): void
    {
        Livewire::actingAs($this->usuario('admin'))
            ->test(Permissions::class)
            ->set('permisos', ['clientes.ver', 'contenido.ver'])
            ->call('guardar');

        $guardados = Role::findByName('creador', 'web')->permissions->pluck('name')->sort()->values()->all();

        $this->assertSame(['clientes.ver', 'contenido.ver'], $guardados);
    }

    public function test_un_permiso_que_no_esta_en_el_catalogo_no_se_guarda(): void
    {
        Livewire::actingAs($this->usuario('admin'))
            ->test(Permissions::class)
            ->set('permisos', ['clientes.ver', 'inventado.total'])
            ->call('guardar');

        $guardados = Role::findByName('creador', 'web')->permissions->pluck('name')->all();

        $this->assertSame(['clientes.ver'], $guardados);
    }

    public function test_al_quitar_el_permiso_el_creador_deja_de_ver_los_clientes(): void
    {
        $creador = $this->usuario('creador');

        $this->actingAs($creador)->get(route('admin.clients.index'))->assertOk();

        $this->permisosDelCreador(['proyectos.ver']);

        $this->actingAs($creador->fresh())
            ->get(route('admin.clients.index'))
            ->assertForbidden();
    }

    public function test_un_creador_sin_el_permiso_de_eliminar_todavia_puede_editar(): void
    {
        $creador = $this->usuario('creador');
        $proyecto = $this->proyectoDe($creador);
        $pagina = $proyecto->sections()->first()->pages()->first();

        $this->permisosDelCreador(['proyectos.ver', 'contenido.ver', 'contenido.editar']);

        $creador = $creador->fresh();

        $this->assertTrue($creador->can('update', $pagina), 'Debería poder editar su página.');
        $this->assertFalse($creador->can('delete', $pagina), 'No debería poder eliminarla.');
    }

    /**
      * Antes esta prueba afirmaba lo contrario: que el permiso no alcanzaba
      * sin tener el proyecto asignado. Desde el 27/11/2026 esto es un taller
      * compartido y el permiso basta. El interruptor es
      * «User::veTodoElContenido()».
      */
    public function test_el_permiso_alcanza_aunque_el_proyecto_no_este_asignado(): void
    {
        $creador = $this->usuario('creador');

        $deOtro = Project::factory()->create();
        $seccion = Section::factory()->create(['project_id' => $deOtro->id]);
        $pagina = Page::factory()->create(['section_id' => $seccion->id]);

        $this->permisosDelCreador(PermisosDelSistema::todos());

        $this->assertTrue($creador->fresh()->can('update', $pagina));
    }

    /** Y sin el permiso no alcanza, lo tenga asignado o no. */
    public function test_sin_el_permiso_no_alcanza_ni_con_el_proyecto_asignado(): void
    {
        $creador = $this->usuario('creador');

        $suyo = Project::factory()->create();
        $suyo->creators()->attach($creador);
        $seccion = Section::factory()->create(['project_id' => $suyo->id]);
        $pagina = Page::factory()->create(['section_id' => $seccion->id]);

        $this->permisosDelCreador(['proyectos.ver', 'contenido.ver']);

        $this->assertFalse($creador->fresh()->can('update', $pagina));
    }

    public function test_al_quitar_la_vista_previa_el_creador_ya_no_la_abre(): void
    {
        $creador = $this->usuario('creador');
        $proyecto = $this->proyectoDe($creador);

        $this->actingAs($creador)
            ->get(route('admin.projects.preview', $proyecto->id))
            ->assertOk();

        $this->permisosDelCreador(['proyectos.ver', 'contenido.ver']);

        $this->actingAs($creador->fresh())
            ->get(route('admin.projects.preview', $proyecto->id))
            ->assertForbidden();
    }

    public function test_el_rol_administrador_no_se_edita(): void
    {
        $usuario = $this->usuario('admin');

        $antes = Role::findByName('admin', 'web')->permissions->pluck('name')->sort()->values()->all();

        Livewire::actingAs($usuario)
            ->test(Permissions::class)
            ->set('rol', PermisosDelSistema::ROL_TOTAL)
            ->assertSet('permisos', PermisosDelSistema::todos())
            ->set('permisos', ['clientes.ver'])
            ->call('guardar');

        $despues = Role::findByName('admin', 'web')->permissions->pluck('name')->sort()->values()->all();

        $this->assertSame($antes, $despues, 'El administrador no debe poder quedarse sin permisos.');
    }

    public function test_la_fila_de_un_modulo_se_marca_completa_de_un_golpe(): void
    {
        $componente = Livewire::actingAs($this->usuario('admin'))
            ->test(Permissions::class)
            ->set('permisos', [])
            ->call('alternarModulo', 'clientes');

        foreach (array_keys(PermisosDelSistema::ACCIONES) as $accion) {
            $this->assertContains("clientes.{$accion}", $componente->get('permisos'));
        }

        // Y se desmarca igual de rápido.
        $componente->call('alternarModulo', 'clientes')
            ->assertSet('permisos', []);
    }

    public function test_sembrar_otra_vez_no_pisa_los_permisos_ajustados(): void
    {
        $this->seed(RolesSeeder::class);

        $this->permisosDelCreador(['clientes.ver']);

        $this->seed(RolesSeeder::class);

        $this->assertSame(
            ['clientes.ver'],
            Role::findByName('creador', 'web')->permissions->pluck('name')->all()
        );
    }

    public function test_el_administrador_conserva_todo_aunque_le_falte_un_permiso_suelto(): void
    {
        $admin = $this->usuario('admin');

        Role::findByName('admin', 'web')->syncPermissions([]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        // Gate::before: el rol admin pasa aunque la tabla de permisos esté vacía.
        $this->actingAs($admin->fresh())
            ->get(route('admin.clients.index'))
            ->assertOk();
    }

    public function test_el_catalogo_y_la_base_de_datos_dicen_lo_mismo(): void
    {
        $this->seed(RolesSeeder::class);

        $enBase = \Spatie\Permission\Models\Permission::pluck('name')->sort()->values()->all();
        $enCatalogo = collect(PermisosDelSistema::todos())->sort()->values()->all();

        $this->assertSame($enCatalogo, $enBase);
    }

    public function test_avisa_de_cambios_sin_guardar_y_los_olvida_al_guardar(): void
    {
        $this->seed(\Database\Seeders\RolesSeeder::class);
        $admin = \App\Models\User::factory()->create()->assignRole('admin');

        $componente = Livewire::actingAs($admin)->test(\App\Livewire\Roles\Permissions::class)
            ->assertDontSee('Cambios sin guardar');

        $componente->call('alternarModulo', 'usuarios')
            ->assertSee('Cambios sin guardar');

        $componente->call('guardar')
            ->assertDontSee('Cambios sin guardar');
    }

    public function test_se_crea_un_rol_de_solo_lectura_desde_la_pantalla(): void
    {
        Livewire::actingAs($this->usuario('admin'))
            ->test(Permissions::class)
            ->call('abrirNuevo')
            ->set('nombreNuevo', 'Revisor de contenido')
            ->set('partirDe', '_consulta')
            ->call('crear')
            ->assertHasNoErrors()
            ->assertSet('rol', 'revisor-de-contenido');

        $rol = Role::findByName('revisor-de-contenido', 'web');

        $this->assertTrue($rol->hasPermissionTo('contenido.ver'));
        $this->assertFalse($rol->hasPermissionTo('contenido.editar'));
    }

    /**
     * La puerta del panel no puede nombrar roles.
     *
     * Estaba como «role:admin|creador», así que un rol nuevo no entraba por
     * muchos permisos que se le marcaran: la pantalla de roles prometía algo
     * que el enrutador negaba.
     */
    public function test_un_rol_nuevo_entra_al_panel_sin_que_nadie_lo_nombre(): void
    {
        $this->usuario('admin');

        Role::findOrCreate('consulta', 'web')
            ->syncPermissions(PermisosDelSistema::porOmision('consulta'));
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $revisor = User::factory()->create()->assignRole('consulta');

        $this->actingAs($revisor)->get(route('admin.projects.index'))->assertOk();
    }

    public function test_un_rol_sin_ningun_permiso_no_abre_el_panel(): void
    {
        $this->usuario('admin');

        Role::findOrCreate('recien-creado', 'web');
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $nadie = User::factory()->create()->assignRole('recien-creado');

        $this->actingAs($nadie)->get(route('admin.dashboard'))->assertForbidden();
    }

    public function test_quien_tiene_el_rol_de_solo_lectura_ve_pero_no_edita(): void
    {
        // Siembra los roles del sistema antes de agregarle uno más.
        $this->usuario('admin');

        Role::findOrCreate('consulta', 'web')
            ->syncPermissions(PermisosDelSistema::porOmision('consulta'));
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $revisor = User::factory()->create()->assignRole('consulta');
        $proyecto = $this->proyectoDe($revisor);
        $pagina = $proyecto->sections()->first()->pages()->first();

        $revisor = $revisor->fresh();

        $this->actingAs($revisor)->get(route('admin.projects.index'))->assertOk();

        $this->assertFalse($revisor->can('update', $pagina), 'No debería poder editar la página.');
        $this->assertFalse($revisor->can('delete', $pagina), 'Ni eliminarla.');
    }

    public function test_un_rol_nuevo_puede_copiar_a_otro(): void
    {
        Livewire::actingAs($this->usuario('admin'))
            ->test(Permissions::class)
            ->call('abrirNuevo')
            ->set('nombreNuevo', 'Creador junior')
            ->set('partirDe', 'creador')
            ->call('crear')
            ->assertHasNoErrors();

        $this->assertEqualsCanonicalizing(
            Role::findByName('creador', 'web')->permissions->pluck('name')->all(),
            Role::findByName('creador-junior', 'web')->permissions->pluck('name')->all(),
        );
    }

    public function test_no_se_crean_dos_roles_con_el_mismo_nombre(): void
    {
        // Desde la 6.7.1.1 el seeder también crea «super-admin»: se compara antes y después.
        $admin = $this->usuario('admin');
        $antes = Role::where('guard_name', 'web')->count();

        Livewire::actingAs($admin)
            ->test(Permissions::class)
            ->call('abrirNuevo')
            ->set('nombreNuevo', 'Creador')
            ->call('crear')
            ->assertHasErrors('nombreNuevo');

        $this->assertSame($antes, Role::where('guard_name', 'web')->count());
    }

    public function test_los_roles_que_siembra_el_sistema_no_se_eliminan(): void
    {
        Livewire::actingAs($this->usuario('admin'))
            ->test(Permissions::class)
            ->set('rol', 'creador')
            ->call('eliminar');

        $this->assertNotNull(Role::where('guard_name', 'web')->where('name', 'creador')->first());
    }

    public function test_un_rol_con_gente_dentro_no_se_elimina(): void
    {
        $admin = $this->usuario('admin');

        Role::findOrCreate('revisor', 'web');
        User::factory()->create()->assignRole('revisor');

        Livewire::actingAs($admin)
            ->test(Permissions::class)
            ->set('rol', 'revisor')
            ->call('eliminar');

        $this->assertNotNull(Role::where('guard_name', 'web')->where('name', 'revisor')->first());
    }

    public function test_un_rol_nuevo_sin_nadie_se_elimina(): void
    {
        $admin = $this->usuario('admin');

        Role::findOrCreate('revisor', 'web');

        Livewire::actingAs($admin)
            ->test(Permissions::class)
            ->set('rol', 'revisor')
            ->call('eliminar')
            ->assertSet('rol', 'creador');

        $this->assertNull(Role::where('guard_name', 'web')->where('name', 'revisor')->first());
    }
}

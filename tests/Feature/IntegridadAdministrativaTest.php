<?php

namespace Tests\Feature;

use App\Livewire\Users\Form;
use App\Livewire\Users\Table;
use App\Models\User;
use App\Support\CuentaProtegida;
use App\Support\PermisosDelSistema;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\RolesSeeder;
use Database\Seeders\UsersSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Fase 6.7.1.1, T-51: ninguna operación del portal deja el sistema sin
 * administradores (instalaciones sin Super Admin), y los seeders se pueden
 * volver a ejecutar sin tocar cuentas, contraseñas ni roles personalizados.
 */
class IntegridadAdministrativaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesSeeder::class);
    }

    public function test_el_unico_administrador_no_puede_quitarse_el_rol(): void
    {
        $ana = User::factory()->create()->assignRole('admin');

        Livewire::actingAs($ana)->test(Form::class)
            ->call('editar', $ana->id)
            ->set('rol', 'creador')
            ->call('guardar')
            ->assertHasErrors('rol');

        $this->assertTrue($ana->fresh()->hasRole('admin'));
        $this->assertSame(1, User::role('admin')->count());
    }

    public function test_con_dos_administradores_uno_puede_dejar_de_serlo_pero_no_el_ultimo(): void
    {
        $ana = User::factory()->create()->assignRole('admin');
        $beto = User::factory()->create()->assignRole('admin');

        // Ana le quita el rol a Beto: queda ella.
        Livewire::actingAs($ana)->test(Form::class)
            ->call('editar', $beto->id)->set('rol', 'creador')->call('guardar')->assertHasNoErrors();
        $this->assertTrue($beto->fresh()->hasRole('creador'));

        // Ahora Ana es la última: no puede quitárselo.
        Livewire::actingAs($ana)->test(Form::class)
            ->call('editar', $ana->id)->set('rol', 'creador')->call('guardar')->assertHasErrors('rol');
        $this->assertTrue($ana->fresh()->hasRole('admin'));
    }

    public function test_un_administrador_puede_dejar_de_serlo_si_queda_otro(): void
    {
        $ana = User::factory()->create()->assignRole('admin');
        User::factory()->create()->assignRole('admin');

        Livewire::actingAs($ana)->test(Form::class)
            ->call('editar', $ana->id)->set('rol', 'creador')->call('guardar')->assertHasNoErrors();

        $this->assertTrue($ana->fresh()->hasRole('creador'));
        $this->assertSame(1, User::role('admin')->count());
    }

    public function test_con_super_admin_los_demas_administradores_se_gestionan_como_siempre(): void
    {
        $sara = User::factory()->create();
        $sara->forceFill(['cuenta_protegida' => true])->save();
        $sara->assignRole('admin', CuentaProtegida::ROL);
        $ana = User::factory()->create()->assignRole('admin');

        // Ana puede quitarse el rol (queda Sara) y Sara puede crear y eliminar administradores.
        Livewire::actingAs($ana)->test(Form::class)
            ->call('editar', $ana->id)->set('rol', 'creador')->call('guardar')->assertHasNoErrors();

        Livewire::actingAs($sara)->test(Form::class)
            ->call('crear')->set('name', 'Nuevo Admin')->set('email', 'nuevo@empresa.test')
            ->set('invitar', false)->set('password', 'ClaveSegura123')->set('rol', 'admin')
            ->call('guardar')->assertHasNoErrors();
        $nuevo = User::where('email', 'nuevo@empresa.test')->firstOrFail();
        $this->assertTrue($nuevo->hasRole('admin'));
        $this->assertFalse($nuevo->esSuperAdmin());

        Livewire::actingAs($sara)->test(Table::class)->call('eliminar', $nuevo->id);
        $this->assertNull(User::find($nuevo->id));
    }

    public function test_eliminar_nunca_deja_el_sistema_sin_administradores(): void
    {
        $ana = User::factory()->create()->assignRole('admin');
        $beto = User::factory()->create()->assignRole('admin');

        // Ana elimina a Beto: queda ella.
        Livewire::actingAs($ana)->test(Table::class)->call('eliminar', $beto->id);
        $this->assertNull(User::find($beto->id));

        // La comprobación de la baja, sin pasar por la política: con una sola
        // cuenta de administrador, eliminarla dejaría el sistema vacío.
        $this->assertTrue(CuentaProtegida::quedariaSinAdministradores($ana));
        $this->assertFalse(CuentaProtegida::quedariaSinAdministradores(User::factory()->create()->assignRole('creador')));
    }

    public function test_los_permisos_de_creadores_y_roles_personalizados_no_cambian(): void
    {
        $creador = Role::findByName('creador');
        $creador->syncPermissions(['clientes.ver', 'proyectos.ver']);
        $revisor = Role::create(['name' => 'revisor', 'guard_name' => 'web']);
        $revisor->syncPermissions(['contenido.ver']);

        $this->seed(RolesSeeder::class);
        $this->seed(RolesSeeder::class);

        $this->assertEqualsCanonicalizing(['clientes.ver', 'proyectos.ver'], $creador->fresh()->permissions->pluck('name')->all());
        $this->assertEqualsCanonicalizing(['contenido.ver'], $revisor->fresh()->permissions->pluck('name')->all());
        $this->assertSame(0, Role::findByName(CuentaProtegida::ROL)->permissions()->count());
        $this->assertCount(count(PermisosDelSistema::todos()), Role::findByName('admin')->permissions);
    }

    public function test_volver_a_sembrar_no_cambia_contrasenas_ni_roles_de_cuentas_existentes(): void
    {
        $this->seed(UsersSeeder::class);
        $admin = User::where('email', 'admin@local.test')->firstOrFail();
        $admin->forceFill(['password' => Hash::make('ClaveCambiada123')])->save();
        $creador = User::where('email', 'creador@local.test')->firstOrFail();
        $creador->syncRoles(['admin']); // alguien lo ascendió desde el portal

        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertTrue(Hash::check('ClaveCambiada123', $admin->fresh()->password));
        $this->assertTrue($creador->fresh()->hasRole('admin'));
        $this->assertFalse($creador->fresh()->hasRole('creador'));
        $this->assertSame(3, User::count());
        $this->assertFalse(CuentaProtegida::existe());
    }

    public function test_en_produccion_no_se_siembra_ninguna_cuenta(): void
    {
        $this->app['env'] = 'production';

        // En producción db:seed pide confirmación; en un despliegue va con --force.
        $this->artisan('db:seed', ['--class' => DatabaseSeeder::class, '--force' => true])->assertSuccessful();

        $this->assertSame(0, User::count());
        $this->assertTrue(Role::where('name', 'admin')->exists());
        $this->assertTrue(Role::where('name', CuentaProtegida::ROL)->exists());
    }
}

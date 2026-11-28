<?php

namespace Tests\Feature;

use App\Livewire\Users\Form;
use App\Notifications\InvitacionDeAcceso;
use App\Models\Project;
use App\Models\User;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

class UsersTest extends TestCase
{
    use RefreshDatabase;

    private function usuario(string $rol): User
    {
        $this->seed(RolesSeeder::class);

        return User::factory()->create()->assignRole($rol);
    }

    public function test_solo_el_administrador_entra_a_usuarios(): void
    {
        $admin = $this->usuario('admin');

        $this->actingAs($admin)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee($admin->name);

        $this->actingAs(User::factory()->create()->assignRole('creador'))
            ->get(route('admin.users.index'))
            ->assertForbidden();
    }

    public function test_la_tabla_de_usuarios_muestra_rol_y_acciones(): void
    {
        $admin = $this->usuario('admin');
        $otro = User::factory()->create(['name' => 'Usuario Listado']);
        $otro->assignRole('creador');

        Livewire::actingAs($admin)
            ->test(\App\Livewire\Users\Table::class)
            ->assertSee('Usuario Listado')
            ->assertSee('Creador')
            // El botón de editar necesita la clave de la fila.
            ->assertSee("usuario-editar', { id: {$otro->id} }", false);
    }

    public function test_el_registro_publico_esta_desactivado(): void
    {
        $this->assertFalse(
            \Laravel\Fortify\Features::enabled(\Laravel\Fortify\Features::registration())
        );
    }

    public function test_el_administrador_crea_un_creador_con_proyectos_asignados(): void
    {
        $admin = $this->usuario('admin');
        $proyecto = Project::factory()->create();

        Livewire::actingAs($admin)
            ->test(Form::class)
            ->call('crear')
            ->set('name', 'Nuevo Creador')
            ->set('email', 'nuevo@local.test')
            ->set('password', 'secreta123')
            ->set('rol', 'creador')
            // Sin invitación: la contraseña la pone el administrador. Al
            // invitar se genera una al azar y esta se descarta.
            ->set('invitar', false)
            ->set('proyectos', [$proyecto->id])
            ->call('guardar')
            ->assertHasNoErrors();

        $usuario = User::firstWhere('email', 'nuevo@local.test');

        $this->assertTrue($usuario->hasRole('creador'));
        $this->assertTrue(Hash::check('secreta123', $usuario->password));
        $this->assertTrue($usuario->projects->contains($proyecto));
    }

    /**
     * El camino normal del alta: no se captura contraseña, se manda la
     * invitación y la persona elige la suya desde el enlace.
     */
    public function test_al_invitar_no_se_captura_contrasena_y_sale_el_correo(): void
    {
        Notification::fake();

        Livewire::actingAs($this->usuario('admin'))
            ->test(Form::class)
            ->call('crear')
            ->set('name', 'Invitada')
            ->set('email', 'invitada@local.test')
            ->set('rol', 'creador')
            ->set('invitar', true)
            ->call('guardar')
            ->assertHasNoErrors();

        $usuario = User::firstWhere('email', 'invitada@local.test');

        $this->assertNotNull($usuario);
        $this->assertTrue($usuario->hasRole('creador'));
        Notification::assertSentTo($usuario, InvitacionDeAcceso::class);
    }

    public function test_al_editar_sin_contrasena_no_se_cambia(): void
    {
        $admin = $this->usuario('admin');
        $otro = User::factory()->create(['password' => Hash::make('original123')]);
        $otro->assignRole('creador');

        Livewire::actingAs($admin)
            ->test(Form::class)
            ->call('editar', $otro->id)
            ->set('name', 'Renombrado')
            ->call('guardar')
            ->assertHasNoErrors();

        $this->assertSame('Renombrado', $otro->fresh()->name);
        $this->assertTrue(Hash::check('original123', $otro->fresh()->password));
    }

    public function test_el_administrador_no_puede_eliminarse_a_si_mismo(): void
    {
        $admin = $this->usuario('admin');

        $this->assertFalse($admin->can('delete', $admin));
    }

    public function test_un_admin_no_guarda_proyectos_asignados(): void
    {
        $admin = $this->usuario('admin');
        $proyecto = Project::factory()->create();

        Livewire::actingAs($admin)
            ->test(Form::class)
            ->call('crear')
            ->set('name', 'Otro Admin')
            ->set('email', 'otroadmin@local.test')
            ->set('password', 'secreta123')
            ->set('rol', 'admin')
            ->set('proyectos', [$proyecto->id])
            ->call('guardar')
            ->assertHasNoErrors();

        $this->assertCount(0, User::firstWhere('email', 'otroadmin@local.test')->projects);
    }
}

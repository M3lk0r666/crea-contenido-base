<?php

namespace Tests\Feature;

use App\Livewire\Users\Form;
use App\Livewire\Users\Table;
use App\Models\User;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Fase 6.7.1: Usuarios con Editorial Sand. Cuida lo que la migración visual
 * no debe perder ni volver a traer: sin colores sueltos (T-11), sin title
 * nativos (T-45, R-58), foto solo si existe (sin servicios externos), y los
 * roles personalizados con su nombre (T-50). El comportamiento lo cubren
 * UsersTest y el script usu671.py.
 */
class UsuariosEditorialSandTest extends TestCase
{
    use RefreshDatabase;

    private const VISTAS = [
        'views/admin/users/index.blade.php',
        'views/admin/users/partials/nombre.blade.php',
        'views/admin/users/partials/rol.blade.php',
        'views/admin/users/partials/acciones.blade.php',
        'views/livewire/users/form.blade.php',
    ];

    public function test_las_vistas_de_usuarios_no_usan_colores_sueltos_ni_title(): void
    {
        $colores = '/\b(?:dark:)?(?:bg|text|border|ring|divide|placeholder|from|to)-(?:slate|gray|zinc|neutral|stone|red|blue|indigo|purple|green|emerald|amber|yellow)-\d{2,3}\b/';

        foreach (self::VISTAS as $vista) {
            $html = file_get_contents(resource_path($vista));
            $this->assertDoesNotMatchRegularExpression($colores, $html, $vista);
            // El title de <x-admin-layout> es el título de la página, no un tooltip nativo.
            $sinLayout = preg_replace('/<x-admin-layout\b[^>]*>/', '', $html);
            $this->assertDoesNotMatchRegularExpression('/\s(?:x-bind:|:)?title=/', $sinLayout, $vista);
        }

        $tabla = file_get_contents(app_path('Livewire/Users/Table.php'));
        $this->assertDoesNotMatchRegularExpression($colores, $tabla);
    }

    public function test_acciones_con_tooltip_propio_y_nombre_accesible(): void
    {
        $acciones = file_get_contents(resource_path('views/admin/users/partials/acciones.blade.php'));
        $this->assertStringContainsString('data-tip="Editar"', $acciones);
        $this->assertStringContainsString('data-tip="Eliminar"', $acciones);
        $this->assertStringContainsString('<span class="sr-only">Editar {{ $usuario->name }}</span>', $acciones);

        $form = file_get_contents(resource_path('views/livewire/users/form.blade.php'));
        $this->assertStringContainsString("x-bind:data-tip=\"ver ? 'Ocultar contraseña' : 'Mostrar contraseña'\"", $form);
        $this->assertStringContainsString('aria-controls="campo-password"', $form);
    }

    public function test_la_foto_solo_se_pinta_si_existe_y_si_no_van_iniciales(): void
    {
        $this->seed(RolesSeeder::class);
        $admin = User::factory()->create(['name' => 'Ana Admin'])->assignRole('admin');
        $conFoto = User::factory()->create(['name' => 'Lucía Foto'])->assignRole('creador');
        $conFoto->forceFill(['profile_photo_path' => 'profile-photos/lucia.jpg'])->save();
        // 6.7.6 (T-52): la foto se pinta si el archivo existe; si no, van las iniciales (<x-avatar>)
        Storage::fake('public');
        Storage::disk('public')->put('profile-photos/lucia.jpg', 'x');
        User::factory()->create(['name' => 'Rita Revisora'])->assignRole('creador');

        // Livewire intercala comentarios <!--[if BLOCK]--> en las directivas: se quitan.
        $html = preg_replace('/<!--.*?-->/s', '', Livewire::actingAs($admin)->test(Table::class)->html());

        $this->assertStringContainsString('profile-photos/lucia.jpg', $html);
        $this->assertStringNotContainsString('ui-avatars.com', $html);
        $this->assertStringContainsString('ui-avatar', $html);
        $this->assertMatchesRegularExpression('/data-avatar="iniciales"[^>]*>\s*RR\s*</', $html);
    }

    public function test_los_roles_personalizados_salen_con_su_nombre(): void
    {
        $this->seed(RolesSeeder::class);
        Role::findOrCreate('revisor-de-contenido', 'web');
        $admin = User::factory()->create()->assignRole('admin');
        User::factory()->create(['name' => 'Rita Revisora'])->assignRole('revisor-de-contenido');

        Livewire::actingAs($admin)->test(Table::class)
            ->assertSee('Revisor de contenido');

        Livewire::actingAs($admin)->test(Form::class)
            ->call('crear')
            ->assertSee('Administrador')
            ->assertSee('Creador de contenido')
            ->assertSee('Revisor de contenido')
            ->assertSee('Rol personalizado: lo que puede hacer se define en Roles y permisos.');
    }
}

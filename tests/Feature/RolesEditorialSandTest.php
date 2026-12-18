<?php

namespace Tests\Feature;

use App\Livewire\Roles\Permissions;
use App\Livewire\Users\Form;
use App\Models\User;
use App\Support\CuentaProtegida;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Fase 6.7.2: Roles y permisos en Editorial Sand, la cuenta Super Admin como
 * tarjeta informativa (no como rol), los textos de T-53 y los tooltips de T-45.
 * Solo se prueba la presentación: la autorización la cubren RolesYPermisosTest,
 * SuperAdminTest e IntegridadAdministrativaTest.
 */
class RolesEditorialSandTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $this->seed(RolesSeeder::class);

        return User::factory()->create()->assignRole('admin');
    }

    private function vista(): string
    {
        return file_get_contents(resource_path('views/livewire/roles/permissions.blade.php'));
    }

    public function test_la_vista_no_usa_colores_sueltos_ni_title_nativo(): void
    {
        $vista = $this->vista();

        $this->assertDoesNotMatchRegularExpression('/\b(?:bg|text|border|ring|divide|from|to)-(?:slate|gray|indigo|amber|green|red|blue|emerald|rose|white|black)\b/', $vista);
        $this->assertDoesNotMatchRegularExpression('/\[(?:#|rgba?\()/', $vista);
        $this->assertDoesNotMatchRegularExpression('/\stitle=/', $vista);
        $this->assertStringContainsString('ui-check', $vista);
        $this->assertStringContainsString('data-tip="Marcar o desmarcar toda la fila"', $vista);
    }

    public function test_los_dieciseis_permisos_siguen_en_la_pagina(): void
    {
        $html = Livewire::actingAs($this->admin())->test(Permissions::class)->set('rol', 'creador')->html();

        $this->assertSame(16, preg_match_all('/wire:model\.live="permisos"/', $html));
        $this->assertStringContainsString('16 de 16 permisos', $html);
        $this->assertStringContainsString('4 de 4', $html);
    }

    public function test_el_contador_de_fila_no_depende_solo_del_color(): void
    {
        $this->seed(RolesSeeder::class);
        Role::findOrCreate('revisor', 'web')->syncPermissions(['clientes.ver']);
        $admin = User::factory()->create()->assignRole('admin');

        $html = Livewire::actingAs($admin)->test(Permissions::class)->set('rol', 'revisor')->html();

        $this->assertStringContainsString('1 de 4', $html);
        $this->assertStringContainsString('0 de 4', $html);
        $this->assertStringContainsString('ri-indeterminate-circle-line', $html);
        $this->assertStringContainsString('ri-checkbox-blank-circle-line', $html);
    }

    public function test_super_admin_es_una_tarjeta_informativa_y_no_un_rol_de_la_matriz(): void
    {
        $admin = $this->admin();
        User::factory()->create(['name' => 'Cuenta Protegida Demo', 'cuenta_protegida' => true])
            ->assignRole(['admin', CuentaProtegida::ROL]);

        $html = Livewire::actingAs($admin)->test(Permissions::class)->html();

        $this->assertStringContainsString('Cuenta protegida del sistema', $html);
        $this->assertStringContainsString('Cuenta Protegida Demo', $html);
        $this->assertStringContainsString('data-tip="Cuenta protegida del sistema"', $html);
        $this->assertStringNotContainsString('value="super-admin"', $html);
        $this->assertStringNotContainsString('alternarModulo(\'super-admin\')', $html);
    }

    public function test_sin_cuenta_super_admin_lo_dice_sin_ofrecer_controles(): void
    {
        $html = Livewire::actingAs($this->admin())->test(Permissions::class)->html();

        $this->assertStringContainsString('Todavía no hay una cuenta Super Admin.', $html);
        $this->assertStringNotContainsString('value="super-admin"', $html);
    }

    public function test_el_administrador_es_de_solo_lectura_y_las_filas_no_ofrecen_tooltip(): void
    {
        $html = Livewire::actingAs($this->admin())->test(Permissions::class)->set('rol', 'admin')->html();

        $this->assertStringContainsString('ui-aviso ui-aviso-info', $html);
        $this->assertStringNotContainsString('data-tip="Marcar o desmarcar toda la fila"', $html);
        $this->assertStringNotContainsString('Eliminar rol', $html);
    }

    public function test_tarjetas_distinguen_roles_del_sistema_y_personalizados(): void
    {
        $this->seed(RolesSeeder::class);
        Role::findOrCreate('editor-externo', 'web');
        $admin = User::factory()->create()->assignRole('admin');

        $html = Livewire::actingAs($admin)->test(Permissions::class)->html();

        $this->assertStringContainsString('Del sistema', $html);
        $this->assertStringContainsString('Personalizado', $html);
        $this->assertStringContainsString('Editor externo', $html);
    }

    public function test_la_confirmacion_de_eliminar_sigue_r39(): void
    {
        $this->seed(RolesSeeder::class);
        Role::findOrCreate('temporal', 'web');
        $admin = User::factory()->create()->assignRole('admin');

        Livewire::actingAs($admin)->test(Permissions::class)
            ->set('rol', 'temporal')
            ->call('confirmarEliminacion')
            ->assertDispatched('wireui:confirm-dialog', function (string $evento, array $datos) {
                $opciones = $datos[0]['options'] ?? $datos['options'] ?? [];

                return ($opciones['icon'] ?? null) === 'error'
                    && ($opciones['accept']['color'] ?? null) === 'negative';
            });
    }

    public function test_t53_los_textos_ya_no_dicen_que_un_creador_solo_ve_lo_asignado(): void
    {
        $roles = $this->vista();
        $this->assertStringNotContainsString('en sus proyectos asignados', $roles);
        $this->assertStringNotContainsString('la asignación dice sobre cuáles proyectos', $roles);
        $this->assertStringContainsString('ve todos los clientes y proyectos', $roles);

        $formulario = file_get_contents(resource_path('views/livewire/users/form.blade.php'));
        $this->assertStringNotContainsString('Solo verá y editará', $formulario);
        $this->assertStringContainsString('No limita lo que ve', $formulario);

        $html = Livewire::actingAs($this->admin())->test(Form::class)->html();
        $this->assertStringNotContainsString('temas', $html);
        $this->assertStringNotContainsString('que se le asignen', $html);
        $this->assertStringContainsString('todos los proyectos', $html);
        $this->assertStringContainsString('El rol decide qué partes del portal ve y qué puede cambiar.', $html);
    }
}

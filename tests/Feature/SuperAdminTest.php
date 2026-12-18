<?php

namespace Tests\Feature;

use App\Livewire\Roles\Permissions;
use App\Livewire\Users\Form;
use App\Livewire\Users\Table;
use App\Models\User;
use App\Support\CuentaProtegida;
use Database\Seeders\RolesSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Fase 6.7.1.1: la cuenta Super Admin. Se crea solo desde consola, es única
 * y nadie la modifica ni la elimina desde el portal; todas las protecciones
 * se comprueban en el servidor (llamadas directas a Livewire incluidas).
 */
class SuperAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesSeeder::class);
    }

    private function superAdmin(array $datos = []): User
    {
        $usuario = User::factory()->create($datos + ['name' => 'Sara Súper']);
        $usuario->forceFill(['cuenta_protegida' => true])->save();

        return $usuario->assignRole('admin', CuentaProtegida::ROL);
    }

    private function crearPorConsola(string $nombre = 'Sara Súper', string $correo = 'sara@empresa.test')
    {
        return $this->artisan('user:super-admin')
            ->expectsQuestion('Nombre de la persona', $nombre)
            ->expectsQuestion('Correo electrónico (con él inicia sesión)', $correo)
            ->expectsConfirmation("¿Crear la cuenta Super Admin para {$nombre} <{$correo}>?", 'yes');
    }

    // ── Consola ────────────────────────────────────────────────────────────

    public function test_el_comando_crea_la_cuenta_protegida_con_contrasena_provisional(): void
    {
        $this->crearPorConsola()
            ->expectsOutputToContain('Cuenta Super Admin creada para sara@empresa.test.')
            ->expectsOutputToContain('solo esta vez')
            ->assertSuccessful();

        $sara = User::where('email', 'sara@empresa.test')->firstOrFail();

        $this->assertTrue($sara->esSuperAdmin());
        $this->assertTrue($sara->hasRole('admin'));
        $this->assertTrue($sara->cuenta_protegida);
        $this->assertTrue($sara->debeCambiarPassword());
        $this->assertNotNull($sara->email_verified_at);
        $this->assertEqualsWithDelta(now()->addHours(72)->timestamp, $sara->password_provisional_vence->timestamp, 5);
        // Solo el hash: ni texto plano ni algo que no sea bcrypt/argon.
        $this->assertTrue(Hash::isHashed($sara->password));
        $this->assertSame(0, preg_match('/^[A-Za-z0-9]{5}-/', $sara->password));
    }

    public function test_una_segunda_ejecucion_no_crea_ni_toca_nada(): void
    {
        $this->crearPorConsola()->assertSuccessful();
        $hash = User::where('email', 'sara@empresa.test')->value('password');

        $this->artisan('user:super-admin')
            ->expectsOutputToContain('ya tiene una cuenta Super Admin')
            ->assertFailed();

        $this->assertSame(1, User::where('cuenta_protegida', true)->count());
        $this->assertSame(1, User::role(CuentaProtegida::ROL)->count());
        $this->assertSame($hash, User::where('email', 'sara@empresa.test')->value('password'));
    }

    public function test_correo_invalido_o_existente_no_crea_la_cuenta(): void
    {
        User::factory()->create(['email' => 'ocupado@empresa.test']);

        $this->artisan('user:super-admin')
            ->expectsQuestion('Nombre de la persona', 'Sara')
            ->expectsQuestion('Correo electrónico (con él inicia sesión)', 'no-es-correo')
            ->expectsOutputToContain('No es un correo válido.')
            ->expectsQuestion('Correo electrónico (con él inicia sesión)', 'ocupado@empresa.test')
            ->expectsOutputToContain('Ya hay una cuenta con ese correo.')
            ->expectsQuestion('Correo electrónico (con él inicia sesión)', '')
            ->expectsOutputToContain('No se creó nada.')
            ->assertFailed();

        $this->assertFalse(CuentaProtegida::existe());
    }

    public function test_sin_roles_sembrados_pide_sembrarlos(): void
    {
        Role::where('name', CuentaProtegida::ROL)->delete();

        $this->artisan('user:super-admin')
            ->expectsOutputToContain('db:seed --class=RolesSeeder')
            ->assertFailed();
    }

    public function test_sin_terminal_interactiva_no_hace_nada(): void
    {
        $this->assertSame(1, Artisan::call('user:super-admin', ['--no-interaction' => true]));
        $this->assertFalse(CuentaProtegida::existe());
    }

    public function test_promover_a_un_administrador_existente_conserva_sus_datos(): void
    {
        $ana = User::factory()->create(['email' => 'ana@empresa.test', 'password' => Hash::make('su-clave-de-siempre')]);
        $ana->assignRole('admin');
        $hash = $ana->password;

        $this->artisan('user:super-admin', ['--promover' => 'ana@empresa.test'])
            ->expectsConfirmation('¿Continuar?', 'yes')
            ->expectsOutputToContain('es ahora la cuenta Super Admin')
            ->assertSuccessful();

        $ana->refresh();
        $this->assertTrue($ana->esSuperAdmin());
        $this->assertTrue($ana->hasRole('admin'));
        $this->assertSame($hash, $ana->password);
        $this->assertFalse($ana->debeCambiarPassword());
    }

    public function test_promover_exige_un_administrador_y_confirmacion(): void
    {
        User::factory()->create(['email' => 'cre@empresa.test'])->assignRole('creador');
        User::factory()->create(['email' => 'adm@empresa.test'])->assignRole('admin');

        $this->artisan('user:super-admin', ['--promover' => 'cre@empresa.test'])
            ->expectsOutputToContain('no es administrador')->assertFailed();

        $this->artisan('user:super-admin', ['--promover' => 'nadie@empresa.test'])
            ->expectsOutputToContain('No existe ninguna cuenta')->assertFailed();

        $this->artisan('user:super-admin', ['--promover' => 'adm@empresa.test'])
            ->expectsConfirmation('¿Continuar?', 'no')->assertFailed();

        $this->assertFalse(CuentaProtegida::existe());
    }

    public function test_la_base_impide_dos_cuentas_protegidas(): void
    {
        $this->superAdmin();
        $otra = User::factory()->create();

        $this->expectException(QueryException::class);
        $otra->forceFill(['cuenta_protegida' => true])->save();
    }

    // ── Portal: Usuarios ───────────────────────────────────────────────────

    public function test_un_administrador_no_puede_editar_ni_eliminar_la_cuenta_protegida(): void
    {
        $sara = $this->superAdmin();
        $admin = User::factory()->create()->assignRole('admin');

        Livewire::actingAs($admin)->test(Form::class)->call('editar', $sara->id)->assertForbidden();

        // Llamada directa, saltándose el botón: tampoco.
        Livewire::actingAs($admin)->test(Form::class)
            ->set('userId', $sara->id)->set('name', 'Cambiado')->set('email', 'otro@empresa.test')
            ->set('password', 'ClaveNueva123')->set('rol', 'creador')
            ->call('guardar')->assertForbidden();

        Livewire::actingAs($admin)->test(Table::class)->call('confirmarEliminacion', $sara->id)->assertForbidden();
        Livewire::actingAs($admin)->test(Table::class)->call('eliminar', $sara->id)->assertForbidden();

        $sara->refresh();
        $this->assertSame('Sara Súper', $sara->name);
        $this->assertTrue($sara->esSuperAdmin());
        $this->assertTrue($sara->hasRole('admin'));
        $this->assertNotNull(User::find($sara->id));
    }

    public function test_la_cuenta_protegida_no_se_elimina_ni_a_si_misma(): void
    {
        $sara = $this->superAdmin();

        Livewire::actingAs($sara)->test(Table::class)->call('eliminar', $sara->id)->assertForbidden();
        $this->assertNotNull(User::find($sara->id));
    }

    public function test_la_cuenta_protegida_edita_su_nombre_pero_no_su_rol_ni_su_contrasena(): void
    {
        $sara = $this->superAdmin(['password' => Hash::make('ClaveDeSara123')]);
        $hash = $sara->password;

        Livewire::actingAs($sara)->test(Form::class)
            ->call('editar', $sara->id)
            ->assertSet('protegida', true)
            ->assertSee('Cuenta protegida del sistema.')
            ->set('name', 'Sara Renombrada')
            ->set('rol', 'creador')          // se ignora
            ->set('password', 'OtraClave123') // se ignora: la contraseña va en Perfil
            ->set('protegida', false)        // el navegador miente: no importa
            ->call('guardar')
            ->assertHasNoErrors();

        $sara->refresh();
        $this->assertSame('Sara Renombrada', $sara->name);
        $this->assertSame($hash, $sara->password);
        $this->assertTrue($sara->esSuperAdmin());
        $this->assertTrue($sara->hasRole('admin'));
        $this->assertFalse($sara->hasRole('creador'));
    }

    public function test_el_rol_super_admin_no_se_asigna_desde_el_formulario(): void
    {
        $admin = User::factory()->create()->assignRole('admin');
        $otro = User::factory()->create()->assignRole('creador');

        Livewire::actingAs($admin)->test(Form::class)
            ->call('crear')
            ->assertDontSee('Super Admin')
            ->set('name', 'Intruso')->set('email', 'intruso@empresa.test')
            ->set('invitar', false)->set('password', 'ClaveSegura123')
            ->set('rol', CuentaProtegida::ROL)
            ->call('guardar')
            ->assertHasErrors('rol');

        Livewire::actingAs($admin)->test(Form::class)
            ->call('editar', $otro->id)
            ->set('rol', CuentaProtegida::ROL)
            ->call('guardar')
            ->assertHasErrors('rol');

        $this->assertFalse(User::where('email', 'intruso@empresa.test')->exists());
        $this->assertFalse($otro->fresh()->esSuperAdmin());
    }

    public function test_creadores_no_alcanzan_nada_de_la_cuenta_protegida(): void
    {
        $sara = $this->superAdmin();
        $creador = User::factory()->create()->assignRole('creador');

        $this->actingAs($creador)->get(route('admin.users.index'))->assertForbidden();
        Livewire::actingAs($creador)->test(Form::class)->call('editar', $sara->id)->assertForbidden();
        Livewire::actingAs($creador)->test(Table::class)->call('eliminar', $sara->id)->assertForbidden();
    }

    public function test_la_cuenta_protegida_entra_a_toda_la_administracion(): void
    {
        $sara = $this->superAdmin();

        $this->actingAs($sara)->get(route('admin.users.index'))->assertOk();
        $this->actingAs($sara)->get(route('admin.roles.index'))->assertOk();
        $this->actingAs($sara)->get(route('admin.settings.index'))->assertOk();
        $this->actingAs($sara)->get(route('admin.dashboard'))->assertOk();
    }

    public function test_la_tabla_la_muestra_como_cuenta_protegida_sin_acciones_para_otros(): void
    {
        $sara = $this->superAdmin();
        $admin = User::factory()->create()->assignRole('admin');

        $html = preg_replace('/<!--.*?-->/s', '', Livewire::actingAs($admin)->test(Table::class)->html());
        $this->assertStringContainsString('Super Admin', $html);
        $this->assertStringContainsString('data-tip="Cuenta protegida del sistema"', $html);
        $this->assertStringContainsString('ri-shield-star-line', $html);
        $this->assertStringNotContainsString("usuario-editar', { id: {$sara->id} }", $html);
        $this->assertStringNotContainsString("confirmarEliminacion({$sara->id})", $html);

        // Ella misma ve «Editar» en su fila, pero no «Eliminar».
        $propio = preg_replace('/<!--.*?-->/s', '', Livewire::actingAs($sara)->test(Table::class)->html());
        $this->assertStringContainsString("usuario-editar', { id: {$sara->id} }", $propio);
        $this->assertStringNotContainsString("confirmarEliminacion({$sara->id})", $propio);
    }

    // ── Portal: Roles y permisos ───────────────────────────────────────────

    public function test_roles_y_permisos_no_muestra_ni_modifica_el_rol_protegido(): void
    {
        $sara = $this->superAdmin();
        $admin = User::factory()->create()->assignRole('admin');

        $componente = Livewire::actingAs($admin)->test(Permissions::class);
        $this->assertArrayNotHasKey(CuentaProtegida::ROL, $componente->viewData('roles'));

        // Darle permisos con una petición hecha a mano: no hay rol que guardar.
        try {
            Livewire::actingAs($admin)->test(Permissions::class)
                ->set('rol', CuentaProtegida::ROL)
                ->set('permisos', ['clientes.ver'])
                ->call('guardar');
        } catch (\Throwable) {
            // Livewire responde con un error (404): lo que importa es la base.
        }
        $this->assertSame(0, Role::findByName(CuentaProtegida::ROL)->permissions()->count());

        // Eliminarlo: no.
        Livewire::actingAs($admin)->test(Permissions::class)
            ->set('rol', CuentaProtegida::ROL)
            ->call('eliminar');
        $this->assertTrue(Role::where('name', CuentaProtegida::ROL)->exists());
        $this->assertTrue($sara->fresh()->esSuperAdmin());
    }

    public function test_no_se_crea_un_rol_con_el_nombre_reservado(): void
    {
        Role::where('name', CuentaProtegida::ROL)->delete(); // aunque todavía no exista en la base
        $admin = User::factory()->create()->assignRole('admin');

        Livewire::actingAs($admin)->test(Permissions::class)
            ->call('abrirNuevo')
            ->set('nombreNuevo', 'Super Admin')
            ->call('crear')
            ->assertHasErrors('nombreNuevo');

        $this->assertFalse(Role::where('name', CuentaProtegida::ROL)->exists());
    }
}

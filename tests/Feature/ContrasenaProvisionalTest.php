<?php

namespace Tests\Feature;

use App\Actions\Fortify\ResetUserPassword;
use App\Actions\Fortify\UpdateUserPassword;
use App\Livewire\Users\Form;
use App\Models\User;
use App\Notifications\InvitacionDeAcceso;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

/**
 * Fase 6.7.1.1: contraseña provisional y cambio obligatorio en el primer
 * acceso. La restricción vive en el servidor (CambioDeContrasenaObligatorio,
 * grupo web): rutas, Perfil y peticiones de Livewire.
 */
class ContrasenaProvisionalTest extends TestCase
{
    use RefreshDatabase;

    private const PROVISIONAL = 'Provisional-123';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesSeeder::class);
    }

    private function conProvisional(string $rol = 'admin', ?\DateTimeInterface $vence = null): User
    {
        $usuario = User::factory()->create(['password' => Hash::make(self::PROVISIONAL)]);
        $usuario->marcarPasswordProvisional($vence)->save();

        return $usuario->assignRole($rol);
    }

    // ── Restricción ────────────────────────────────────────────────────────

    public function test_con_provisional_todas_las_paginas_llevan_a_establecer_la_contrasena(): void
    {
        $ana = $this->conProvisional();

        foreach ([route('admin.dashboard'), route('admin.users.index'), route('admin.roles.index'), route('profile.show'), '/admin/clientes'] as $url) {
            $this->actingAs($ana)->get($url)->assertRedirect(route('password.provisional'));
        }

        $this->actingAs($ana)->get(route('password.provisional'))
            ->assertOk()
            ->assertSee('Establece tu contraseña')
            ->assertSee('Actualizar contraseña')
            ->assertSee('Cerrar sesión');
    }

    public function test_con_provisional_no_se_aceptan_peticiones_de_livewire_ni_formularios(): void
    {
        $ana = $this->conProvisional();

        $this->actingAs($ana)
            ->post('/livewire/update', ['components' => []], ['X-Livewire' => 'true'])
            ->assertForbidden();

        $this->actingAs($ana)
            ->put(route('user-profile-information.update'), ['name' => 'Otro', 'email' => 'otro@empresa.test'])
            ->assertForbidden();

        $this->assertNotSame('Otro', $ana->fresh()->name);
    }

    public function test_con_provisional_se_puede_cerrar_sesion(): void
    {
        $ana = $this->conProvisional();

        $this->actingAs($ana)->post(route('logout'))->assertRedirect();
        $this->assertGuest();
    }

    public function test_sin_provisional_la_pantalla_no_aplica(): void
    {
        $ana = User::factory()->create()->assignRole('admin');

        $this->actingAs($ana)->get(route('admin.dashboard'))->assertOk();
        $this->actingAs($ana)->get(route('password.provisional'))->assertRedirect(config('fortify.home'));
    }

    // ── Cambio ─────────────────────────────────────────────────────────────

    public function test_errores_contrasena_actual_confirmacion_reglas_y_reutilizacion(): void
    {
        $ana = $this->conProvisional();
        $enviar = fn (array $datos) => $this->actingAs($ana)->from(route('password.provisional'))
            ->put(route('password.provisional.actualizar'), $datos);

        $enviar(['current_password' => 'no-es', 'password' => 'NuevaClave123', 'password_confirmation' => 'NuevaClave123'])
            ->assertSessionHasErrors('current_password');
        $enviar(['current_password' => self::PROVISIONAL, 'password' => 'NuevaClave123', 'password_confirmation' => 'Distinta123'])
            ->assertSessionHasErrors('password');
        $enviar(['current_password' => self::PROVISIONAL, 'password' => 'corta', 'password_confirmation' => 'corta'])
            ->assertSessionHasErrors('password');
        $enviar(['current_password' => self::PROVISIONAL, 'password' => self::PROVISIONAL, 'password_confirmation' => self::PROVISIONAL])
            ->assertSessionHasErrors(['password' => 'La nueva contraseña no puede ser la provisional. Elige una distinta.']);

        $this->assertTrue($ana->fresh()->debeCambiarPassword());
        $this->assertTrue(Hash::check(self::PROVISIONAL, $ana->fresh()->password));
    }

    public function test_el_cambio_correcto_cierra_todo_y_pide_entrar_de_nuevo(): void
    {
        $ana = $this->conProvisional();
        $ana->forceFill(['remember_token' => 'token-viejo'])->save();
        DB::table('sessions')->insert([
            ['id' => 'sesion-a', 'user_id' => $ana->id, 'payload' => '', 'last_activity' => time()],
            ['id' => 'sesion-b', 'user_id' => $ana->id, 'payload' => '', 'last_activity' => time()],
        ]);
        config(['session.driver' => 'database']);

        $this->actingAs($ana)
            ->put(route('password.provisional.actualizar'), [
                'current_password' => self::PROVISIONAL,
                'password' => 'DefinitivaSegura123',
                'password_confirmation' => 'DefinitivaSegura123',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHas('status', 'Tu contraseña quedó actualizada. Inicia sesión con la nueva.');

        $this->assertGuest();
        $ana->refresh();
        $this->assertFalse($ana->debeCambiarPassword());
        $this->assertNull($ana->password_provisional_vence);
        $this->assertNotSame('token-viejo', $ana->remember_token);
        $this->assertSame(0, DB::table('sessions')->where('user_id', $ana->id)->count());

        // La anterior ya no entra; la nueva sí, y va directo al panel.
        $this->post('/login', ['email' => $ana->email, 'password' => self::PROVISIONAL])->assertSessionHasErrors();
        $this->assertGuest();
        $this->post('/login', ['email' => $ana->email, 'password' => 'DefinitivaSegura123'])->assertRedirect(config('fortify.home'));
        $this->get(route('admin.dashboard'))->assertOk();
    }

    public function test_primer_acceso_real_con_la_provisional(): void
    {
        $ana = $this->conProvisional();

        $this->post('/login', ['email' => $ana->email, 'password' => self::PROVISIONAL])->assertRedirect(config('fortify.home'));
        $this->get(route('admin.dashboard'))->assertRedirect(route('password.provisional'));
    }

    public function test_una_provisional_vencida_cierra_la_sesion(): void
    {
        $ana = $this->conProvisional(vence: now()->subMinute());

        // Inicio de sesión real: la contraseña es correcta, pero ya venció.
        $this->post('/login', ['email' => $ana->email, 'password' => self::PROVISIONAL])->assertRedirect(config('fortify.home'));
        $this->get(route('admin.dashboard'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['email' => 'Tu contraseña provisional venció. Pide una nueva a quien administra el portal.']);
        $this->assertGuest('web');

        // La sesión quedó cerrada: ni el panel ni establecer la nueva.
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
        // En HTTP real cada petición empieza sin sesión (302 al inicio de sesión); en la
        // prueba el guard «sanctum» conserva al usuario entre peticiones y el middleware
        // vuelve a cortar con 403. En los dos casos la contraseña no cambia.
        $respuesta = $this->put(route('password.provisional.actualizar'), [
            'current_password' => self::PROVISIONAL, 'password' => 'DefinitivaSegura123', 'password_confirmation' => 'DefinitivaSegura123',
        ]);
        $this->assertContains($respuesta->status(), [302, 403]);
        $this->assertTrue($ana->fresh()->debeCambiarPassword());
        $this->assertTrue(Hash::check(self::PROVISIONAL, $ana->fresh()->password));
    }

    public function test_con_dos_pasos_primero_el_codigo_y_despues_el_cambio(): void
    {
        $google = new Google2FA;
        $secreto = $google->generateSecretKey();
        $ana = $this->conProvisional();
        $ana->forceFill([
            'two_factor_secret' => encrypt($secreto),
            'two_factor_recovery_codes' => encrypt(json_encode(['codigo-uno'])),
            'two_factor_confirmed_at' => now(),
        ])->save();

        $this->post('/login', ['email' => $ana->email, 'password' => self::PROVISIONAL])->assertRedirect(route('two-factor.login'));
        $this->assertGuest();

        $this->post(route('two-factor.login.store'), ['code' => $google->getCurrentOtp($secreto)])->assertRedirect(config('fortify.home'));
        $this->get(route('admin.dashboard'))->assertRedirect(route('password.provisional'));

        $this->put(route('password.provisional.actualizar'), [
            'current_password' => self::PROVISIONAL, 'password' => 'DefinitivaSegura123', 'password_confirmation' => 'DefinitivaSegura123',
        ])->assertRedirect(route('login'));

        $this->assertNotNull($ana->fresh()->two_factor_confirmed_at); // los dos pasos siguen activos
    }

    // ── Otros caminos ──────────────────────────────────────────────────────

    public function test_contrasena_puesta_por_un_administrador_es_provisional_la_invitacion_no(): void
    {
        Notification::fake();
        $admin = User::factory()->create()->assignRole('admin');

        Livewire::actingAs($admin)->test(Form::class)->call('crear')
            ->set('name', 'Con Clave')->set('email', 'clave@empresa.test')
            ->set('invitar', false)->set('password', 'ClaveSegura123')->set('rol', 'creador')
            ->call('guardar')->assertHasNoErrors();
        $conClave = User::where('email', 'clave@empresa.test')->firstOrFail();
        $this->assertTrue($conClave->debeCambiarPassword());
        $this->assertNull($conClave->password_provisional_vence);

        Livewire::actingAs($admin)->test(Form::class)->call('crear')
            ->set('name', 'Invitada')->set('email', 'invitada@empresa.test')
            ->set('invitar', true)->set('rol', 'creador')
            ->call('guardar')->assertHasNoErrors();
        $invitada = User::where('email', 'invitada@empresa.test')->firstOrFail();
        $this->assertFalse($invitada->debeCambiarPassword());
        Notification::assertSentTo($invitada, InvitacionDeAcceso::class);

        // Cambiarle la contraseña a otra persona: provisional. La propia: no.
        $otro = User::factory()->create()->assignRole('creador');
        Livewire::actingAs($admin)->test(Form::class)->call('editar', $otro->id)
            ->set('password', 'OtraClave1234')->call('guardar')->assertHasNoErrors();
        $this->assertTrue($otro->fresh()->debeCambiarPassword());

        Livewire::actingAs($admin)->test(Form::class)->call('editar', $admin->id)
            ->set('password', 'MiClaveNueva123')->call('guardar')->assertHasNoErrors();
        $this->assertFalse($admin->fresh()->debeCambiarPassword());

        // Editar sin contraseña no marca nada.
        $sinCambio = User::factory()->create()->assignRole('creador');
        Livewire::actingAs($admin)->test(Form::class)->call('editar', $sinCambio->id)
            ->set('name', 'Solo el nombre')->call('guardar')->assertHasNoErrors();
        $this->assertFalse($sinCambio->fresh()->debeCambiarPassword());
    }

    public function test_recuperacion_por_correo_y_cambio_desde_perfil_retiran_el_indicador(): void
    {
        $ana = $this->conProvisional();
        app(ResetUserPassword::class)->reset($ana, ['password' => 'PorCorreo1234', 'password_confirmation' => 'PorCorreo1234']);
        $this->assertFalse($ana->fresh()->debeCambiarPassword());

        $beto = $this->conProvisional('creador');
        $this->actingAs($beto); // la regla current_password compara con quien tiene la sesión
        app(UpdateUserPassword::class)->update($beto, [
            'current_password' => self::PROVISIONAL, 'password' => 'DesdePerfil123', 'password_confirmation' => 'DesdePerfil123',
        ]);
        $this->assertFalse($beto->fresh()->debeCambiarPassword());
    }

    public function test_las_cuentas_existentes_no_se_marcan(): void
    {
        $antes = User::factory()->count(3)->create();

        $this->seed(RolesSeeder::class);

        foreach ($antes as $usuario) {
            $this->assertFalse($usuario->fresh()->debeCambiarPassword());
        }
    }

    // ── Consola: user:password ─────────────────────────────────────────────

    public function test_user_password_genera_una_provisional_y_cierra_accesos(): void
    {
        $ana = User::factory()->create(['email' => 'ana@empresa.test', 'remember_token' => 'token-viejo']);
        $ana->assignRole('creador');
        $hash = $ana->password;
        DB::table('sessions')->insert(['id' => 's1', 'user_id' => $ana->id, 'payload' => '', 'last_activity' => time()]);
        DB::table('password_reset_tokens')->insert(['email' => 'ana@empresa.test', 'token' => 'x', 'created_at' => now()]);
        config(['session.driver' => 'database']);

        $this->artisan('user:password', ['correo' => 'ana@empresa.test', '--generar' => true])
            ->expectsOutputToContain('solo esta vez')
            ->expectsOutputToContain('Sesiones cerradas: 1')
            ->assertSuccessful();

        $ana->refresh();
        $this->assertNotSame($hash, $ana->password);
        $this->assertTrue($ana->debeCambiarPassword());
        $this->assertEqualsWithDelta(now()->addHours(72)->timestamp, $ana->password_provisional_vence->timestamp, 5);
        $this->assertNotSame('token-viejo', $ana->remember_token);
        $this->assertSame(0, DB::table('sessions')->where('user_id', $ana->id)->count());
        $this->assertSame(0, DB::table('password_reset_tokens')->where('email', 'ana@empresa.test')->count());
        $this->assertTrue($ana->hasRole('creador'));
    }

    public function test_user_password_escrita_con_confirmacion(): void
    {
        $ana = User::factory()->create(['email' => 'ana@empresa.test'])->assignRole('admin');

        $this->artisan('user:password', ['correo' => 'ana@empresa.test'])
            ->expectsChoice('Contraseña provisional para '.$ana->name.' <ana@empresa.test>', 'escribir', ['generar' => 'Generarla (recomendado)', 'escribir' => 'Escribirla yo'])
            ->expectsQuestion('Contraseña provisional (no se ve al escribir)', 'EscritaSegura123')
            ->expectsQuestion('Repítela', 'EscritaSegura123')
            ->doesntExpectOutputToContain('EscritaSegura123')
            ->assertSuccessful();

        $this->assertTrue(Hash::check('EscritaSegura123', $ana->fresh()->password));
        $this->assertTrue($ana->fresh()->debeCambiarPassword());
        $this->assertTrue($ana->fresh()->hasRole('admin'));
    }

    public function test_user_password_rechaza_confirmacion_distinta_corta_o_correo_inexistente(): void
    {
        $ana = User::factory()->create(['email' => 'ana@empresa.test']);
        $hash = $ana->password;
        $opciones = ['generar' => 'Generarla (recomendado)', 'escribir' => 'Escribirla yo'];

        $this->artisan('user:password', ['correo' => 'ana@empresa.test'])
            ->expectsChoice('Contraseña provisional para '.$ana->name.' <ana@empresa.test>', 'escribir', $opciones)
            ->expectsQuestion('Contraseña provisional (no se ve al escribir)', 'EscritaSegura123')
            ->expectsQuestion('Repítela', 'OtraDistinta123')
            ->expectsOutputToContain('no coinciden')
            ->assertFailed();

        $this->artisan('user:password', ['correo' => 'ana@empresa.test'])
            ->expectsChoice('Contraseña provisional para '.$ana->name.' <ana@empresa.test>', 'escribir', $opciones)
            ->expectsQuestion('Contraseña provisional (no se ve al escribir)', 'corta')
            ->expectsQuestion('Repítela', 'corta')
            ->assertFailed();

        $this->artisan('user:password', ['correo' => 'nadie@empresa.test'])
            ->expectsOutputToContain('No existe ninguna cuenta')
            ->assertFailed();

        $this->assertSame($hash, $ana->fresh()->password);
        $this->assertFalse($ana->fresh()->debeCambiarPassword());
        $this->assertFalse(User::where('email', 'nadie@empresa.test')->exists());
        $this->assertSame(1, Artisan::call('user:password', ['correo' => 'ana@empresa.test', '--generar' => true, '--no-interaction' => true]));
    }

    public function test_user_password_no_desactiva_los_dos_pasos(): void
    {
        $ana = User::factory()->create(['email' => 'ana@empresa.test']);
        $ana->forceFill(['two_factor_secret' => encrypt('SECRETO'), 'two_factor_confirmed_at' => now()])->save();

        $this->artisan('user:password', ['correo' => 'ana@empresa.test', '--generar' => true])
            ->expectsOutputToContain('La verificación en dos pasos sigue activa')
            ->assertSuccessful();

        $this->assertNotNull($ana->fresh()->two_factor_secret);
        $this->assertNotNull($ana->fresh()->two_factor_confirmed_at);
    }
}

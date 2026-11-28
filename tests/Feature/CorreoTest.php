<?php

namespace Tests\Feature;

use App\Livewire\Settings\Form as ConfiguracionForm;
use App\Livewire\Users\Form as UsuariosForm;
use App\Models\User;
use App\Notifications\CorreoDePrueba;
use App\Notifications\InvitacionDeAcceso;
use App\Notifications\RestablecerContrasena;
use App\Services\Ajustes\AjustesDelSistema;
use App\Services\Correo\ConfiguradorDeCorreo;
use Database\Seeders\RolesSeeder;
use Illuminate\Contracts\Notifications\Dispatcher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * El correo del sistema: la invitación de alta, el restablecimiento de
 * contraseña y el botón de prueba.
 */
class CorreoTest extends TestCase
{
    use RefreshDatabase;

    private function usuario(string $rol): User
    {
        $this->seed(RolesSeeder::class);

        return User::factory()->create()->assignRole($rol);
    }

    /** Deja el correo configurado y encendido, como tras guardar la pantalla. */
    private function correoConfigurado(): void
    {
        app(AjustesDelSistema::class)->guardar([
            'correo_activo' => '1',
            'correo_servidor' => 'smtp.office365.com',
            'correo_puerto' => '587',
            'correo_cifrado' => 'tls',
            'correo_usuario' => 'buzon@empresa.com',
            'correo_clave' => 'clave-de-aplicacion',
            'correo_remitente' => '',
            'correo_remitente_nombre' => '',
        ]);
    }

    public function test_dar_de_alta_manda_la_invitacion(): void
    {
        Notification::fake();

        Livewire::actingAs($this->usuario('admin'))
            ->test(UsuariosForm::class)
            ->call('crear')
            ->set('name', 'Persona Nueva')
            ->set('email', 'nueva@empresa.com')
            ->set('rol', 'creador')
            ->call('guardar')
            ->assertHasNoErrors();

        $nueva = User::where('email', 'nueva@empresa.com')->first();

        $this->assertNotNull($nueva);
        Notification::assertSentTo($nueva, InvitacionDeAcceso::class);
    }

    /** Invitando no hace falta escribir contraseña: la elige la persona. */
    public function test_invitando_la_contrasena_no_es_obligatoria(): void
    {
        Notification::fake();

        Livewire::actingAs($this->usuario('admin'))
            ->test(UsuariosForm::class)
            ->call('crear')
            ->set('name', 'Sin Clave')
            ->set('email', 'sinclave@empresa.com')
            ->call('guardar')
            ->assertHasNoErrors('password');
    }

    /** Sin invitación sí hay que escribirla: si no, nadie podría entrar. */
    public function test_sin_invitacion_la_contrasena_es_obligatoria(): void
    {
        Notification::fake();

        Livewire::actingAs($this->usuario('admin'))
            ->test(UsuariosForm::class)
            ->call('crear')
            ->set('invitar', false)
            ->set('name', 'Con Clave')
            ->set('email', 'conclave@empresa.com')
            ->call('guardar')
            ->assertHasErrors(['password' => 'required']);

        Notification::assertNothingSent();
    }

    public function test_sin_invitacion_se_guarda_la_contrasena_y_no_sale_correo(): void
    {
        Notification::fake();

        Livewire::actingAs($this->usuario('admin'))
            ->test(UsuariosForm::class)
            ->call('crear')
            ->set('invitar', false)
            ->set('name', 'Con Clave')
            ->set('email', 'conclave@empresa.com')
            ->set('password', 'secreta-de-prueba')
            ->call('guardar')
            ->assertHasNoErrors();

        $creada = User::where('email', 'conclave@empresa.com')->first();

        $this->assertTrue(Hash::check('secreta-de-prueba', $creada->password));
        Notification::assertNothingSent();
    }

    /** Editar a alguien no vuelve a invitarlo. */
    public function test_editar_no_manda_invitacion(): void
    {
        $admin = $this->usuario('admin');
        $otra = User::factory()->create(['name' => 'Ya estaba']);

        Notification::fake();

        Livewire::actingAs($admin)
            ->test(UsuariosForm::class)
            ->call('editar', $otra->id)
            ->set('name', 'Nombre cambiado')
            ->call('guardar')
            ->assertHasNoErrors();

        Notification::assertNothingSent();
        $this->assertSame('Nombre cambiado', $otra->fresh()->name);
    }

    /**
     * Si el correo no sale, la cuenta igual se crea: deshacerla obligaría al
     * administrador a capturarla otra vez, y la persona puede entrar con
     * «olvidé mi contraseña».
     */
    public function test_si_la_invitacion_falla_la_cuenta_igual_queda(): void
    {
        Notification::fake();

        // El fallo tiene que venir de donde vendría de verdad: del envío.
        $this->app->bind(Dispatcher::class, fn () => new class implements Dispatcher
        {
            public function send($notifiables, $notification)
            {
                throw new \RuntimeException('SMTP caído');
            }

            public function sendNow($notifiables, $notification, ?array $channels = null)
            {
                throw new \RuntimeException('SMTP caído');
            }
        });

        Livewire::actingAs($this->usuario('admin'))
            ->test(UsuariosForm::class)
            ->call('crear')
            ->set('name', 'Pese Al Fallo')
            ->set('email', 'pese@empresa.com')
            ->call('guardar')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('users', ['email' => 'pese@empresa.com']);
    }

    public function test_el_restablecimiento_usa_el_correo_en_espanol(): void
    {
        Notification::fake();

        $usuario = User::factory()->create();
        $usuario->sendPasswordResetNotification('un-token');

        Notification::assertSentTo($usuario, RestablecerContrasena::class);
    }

    public function test_el_boton_de_prueba_manda_el_correo(): void
    {
        Notification::fake();
        $this->correoConfigurado();

        Livewire::actingAs($this->usuario('admin'))
            ->test(ConfiguracionForm::class)
            ->set('correoDePrueba', 'yo@empresa.com')
            ->call('probarCorreo')
            ->assertHasNoErrors();

        Notification::assertSentOnDemand(CorreoDePrueba::class);
    }

    /** Sin configurar no se manda nada: se avisa y punto. */
    public function test_el_boton_de_prueba_avisa_si_el_correo_no_esta_configurado(): void
    {
        Notification::fake();

        Livewire::actingAs($this->usuario('admin'))
            ->test(ConfiguracionForm::class)
            ->set('correoDePrueba', 'yo@empresa.com')
            ->call('probarCorreo');

        Notification::assertNothingSent();
    }

    public function test_el_boton_de_prueba_pide_un_correo_valido(): void
    {
        Notification::fake();
        $this->correoConfigurado();

        Livewire::actingAs($this->usuario('admin'))
            ->test(ConfiguracionForm::class)
            ->set('correoDePrueba', 'esto-no-es-un-correo')
            ->call('probarCorreo')
            ->assertHasErrors(['correoDePrueba' => 'email']);

        Notification::assertNothingSent();
    }

    /** La configuración no es de cualquiera. */
    public function test_un_creador_no_prueba_el_correo(): void
    {
        $this->actingAs($this->usuario('creador'))
            ->get(route('admin.settings.index'))
            ->assertForbidden();
    }

    // ───────────────── la configuración guardada ─────────────────

    /**
     * Agregar un ajuste nuevo no debe romper la pantalla.
     *
     * La caché guarda el arreglo entero y es «para siempre»: si se llenó
     * antes de que el campo existiera, no lo trae. Esto reproduce esa
     * situación metiendo a mano una caché vieja.
     */
    public function test_un_ajuste_nuevo_no_rompe_aunque_la_cache_sea_vieja(): void
    {
        \Illuminate\Support\Facades\Cache::forever('ajustes.sistema', [
            'empresa_nombre' => 'Netjer',
            'empresa_sitio' => '',
            'empresa_correo' => '',
            'empresa_telefono' => '',
            'empresa_logo' => '',
            'pie_documento' => '',
            // Sin ninguna clave de correo: así estaba antes del cambio.
        ]);

        $todos = app(AjustesDelSistema::class)->todos();

        $this->assertArrayHasKey('correo_activo', $todos);
        $this->assertSame('0', $todos['correo_activo']);
        $this->assertSame('Netjer', $todos['empresa_nombre'], 'Lo guardado no se pierde.');

        $this->actingAs($this->usuario('admin'))
            ->get(route('admin.settings.index'))
            ->assertOk();
    }

    /** Es la contraseña de un buzón real: no puede quedar legible en la base. */
    public function test_la_contrasena_del_correo_se_guarda_cifrada(): void
    {
        $this->correoConfigurado();

        $guardado = \App\Models\Setting::where('key', 'correo_clave')->value('value');

        $this->assertNotSame('clave-de-aplicacion', $guardado);
        $this->assertSame('clave-de-aplicacion', app(AjustesDelSistema::class)->claveDeCorreo());
    }

    /** En blanco significa «déjala como está», no «bórrala». */
    public function test_guardar_sin_escribir_la_contrasena_conserva_la_que_habia(): void
    {
        $this->correoConfigurado();

        app(AjustesDelSistema::class)->guardar([
            'correo_usuario' => 'otro@empresa.com',
            'correo_clave' => '',
        ]);

        $this->assertSame('clave-de-aplicacion', app(AjustesDelSistema::class)->claveDeCorreo());
    }

    public function test_la_configuracion_guardada_se_aplica_al_mandar(): void
    {
        $this->correoConfigurado();

        app(ConfiguradorDeCorreo::class)->aplicar();

        $this->assertSame('smtp', config('mail.default'));
        $this->assertSame('smtp.office365.com', config('mail.mailers.smtp.host'));
        $this->assertSame(587, config('mail.mailers.smtp.port'));
        $this->assertSame('smtp', config('mail.mailers.smtp.scheme'), 'En 587 el cifrado es STARTTLS.');
        $this->assertSame('clave-de-aplicacion', config('mail.mailers.smtp.password'));
        $this->assertSame('buzon@empresa.com', config('mail.from.address'), 'Sin remitente propio, la cuenta.');
    }

    /** En 465 el cifrado empieza desde el saludo. */
    public function test_el_cifrado_ssl_usa_el_esquema_smtps(): void
    {
        $this->correoConfigurado();
        app(AjustesDelSistema::class)->guardar(['correo_cifrado' => 'ssl', 'correo_puerto' => '465']);

        app(ConfiguradorDeCorreo::class)->aplicar();

        $this->assertSame('smtps', config('mail.mailers.smtp.scheme'));
    }

    /** Sin configuración propia no se toca nada: manda lo que diga el .env. */
    public function test_sin_configuracion_no_se_pisa_el_env(): void
    {
        config(['mail.mailers.smtp.host' => 'el-del-env']);

        app(ConfiguradorDeCorreo::class)->aplicar();

        $this->assertSame('el-del-env', config('mail.mailers.smtp.host'));
    }

    /** Encender sin contraseña dejaría el correo roto en silencio. */
    public function test_no_se_puede_encender_el_correo_sin_contrasena(): void
    {
        Livewire::actingAs($this->usuario('admin'))
            ->test(ConfiguracionForm::class)
            ->set('correo_activo', true)
            ->set('correo_servidor', 'smtp.office365.com')
            ->set('correo_puerto', '587')
            ->set('correo_usuario', 'buzon@empresa.com')
            ->set('correo_clave', '')
            ->call('guardarCorreo')
            ->assertHasErrors('correo_clave');
    }

    public function test_la_pantalla_guarda_el_correo(): void
    {
        Livewire::actingAs($this->usuario('admin'))
            ->test(ConfiguracionForm::class)
            ->set('correo_activo', true)
            ->set('correo_servidor', 'smtp.office365.com')
            ->set('correo_puerto', '587')
            ->set('correo_cifrado', 'tls')
            ->set('correo_usuario', 'buzon@empresa.com')
            ->set('correo_clave', 'secreta')
            ->call('guardarCorreo')
            ->assertHasNoErrors()
            // La contraseña no se queda en el componente después de guardar.
            ->assertSet('correo_clave', '');

        $this->assertTrue(app(ConfiguradorDeCorreo::class)->estaListo());
    }

    /** La pantalla nunca devuelve la contraseña guardada. */
    public function test_la_pantalla_no_muestra_la_contrasena_guardada(): void
    {
        $this->correoConfigurado();

        Livewire::actingAs($this->usuario('admin'))
            ->test(ConfiguracionForm::class)
            ->assertSet('correo_clave', '')
            ->assertSet('hayClaveGuardada', true)
            ->assertDontSee('clave-de-aplicacion');
    }
}
